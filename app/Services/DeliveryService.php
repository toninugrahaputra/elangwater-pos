<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\Sale;
use App\Support\WebpImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Alur Delivery Order:
 *
 *   waiting --berangkat--> shipping --sampai--> delivered
 *                          shipping --gagal---> failed --jadwal ulang--> waiting
 *   waiting / failed --penjualan dibatalkan--> cancelled
 *
 * Urutan kunci selalu penjualan dulu, baru DO, supaya pembatalan dan pengiriman tidak saling menunggu.
 */
class DeliveryService
{
    public const LABELS = [
        'waiting' => 'menunggu', 'shipping' => 'sedang dikirim', 'delivered' => 'sudah terkirim',
        'failed' => 'gagal dikirim', 'cancelled' => 'dibatalkan',
    ];

    public function query(): Builder
    {
        return Delivery::query()->with(['sale.items', 'sale.cashier:id,name', 'logs.user:id,name']);
    }

    public function find(int $id): ?Delivery
    {
        return $this->query()->find($id);
    }

    /** Dipanggil di dalam transaksi pemanggil, setelah baris penjualan dibuat atau dikunci. */
    public function createFor(Sale $sale, array $data, int $userId): Delivery
    {
        $delivery = Delivery::create([
            'delivery_number' => $this->nextNumber(),
            'sale_id' => $sale->id,
            'status' => 'waiting',
            'recipient_name' => $data['recipient_name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'scheduled_date' => $data['scheduled_date'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $userId,
        ]);
        $this->log($delivery, $userId, 'DO dibuat');

        return $delivery;
    }

    /** DO untuk penjualan yang sudah tersimpan. */
    public function createForSale(int $saleId, array $data, int $userId): ?Delivery
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($saleId, $data, $userId) {
                    $sale = Sale::query()->lockForUpdate()->find($saleId);
                    if (! $sale) {
                        return null;
                    }
                    if ($sale->status === Sale::STATUS_CANCELLED) {
                        throw new BusinessRuleException('Penjualan ini sudah dibatalkan, jadi tidak bisa dikirim.');
                    }
                    if ($existing = Delivery::where('sale_id', $saleId)->value('delivery_number')) {
                        throw new BusinessRuleException("Penjualan ini sudah punya {$existing}.");
                    }

                    return $this->find($this->createFor($sale, $data, $userId)->id);
                }, 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    public function update(int $id, array $data, int $userId): ?Delivery
    {
        return $this->change($id, ['waiting', 'failed'], 'diubah', function (Delivery $d) use ($data) {
            $d->update($data);
        });
    }

    public function ship(int $id, string $driver, int $userId): ?Delivery
    {
        return $this->change($id, ['waiting'], 'diberangkatkan', function (Delivery $d) use ($driver, $userId) {
            $d->update(['status' => 'shipping', 'driver_name' => $driver, 'shipped_at' => now()]);
            $this->log($d, $userId, "Driver: {$driver}");
        });
    }

    public function deliver(int $id, string $receivedBy, ?UploadedFile $photo, int $userId): ?Delivery
    {
        return $this->withPhoto($id, $photo, fn (?string $path) => $this->change($id, ['shipping'], 'diselesaikan', function (Delivery $d) use ($receivedBy, $path, $userId) {
            $d->update(['status' => 'delivered', 'received_by' => $receivedBy, 'delivered_at' => now(), 'proof_path' => $path]);
            $this->log($d, $userId, "Diterima oleh {$receivedBy}");
        }));
    }

    /** Foto menyusul, atau mengganti foto yang salah. */
    public function attachProof(int $id, UploadedFile $photo, int $userId): ?Delivery
    {
        $old = null;
        // Bukan arrow function: $old harus terisi lewat referensi.
        $delivery = $this->withPhoto($id, $photo, function (?string $path) use ($id, $userId, &$old) {
            return $this->change($id, ['delivered'], 'diberi foto bukti', function (Delivery $d) use ($path, $userId, &$old) {
                $old = $d->proof_path;
                $d->update(['proof_path' => $path]);
                $this->log($d, $userId, $old ? 'Foto bukti diganti' : 'Foto bukti ditambahkan');
            });
        });
        if ($delivery && $old) {
            Storage::disk('local')->delete($old);
        }

        return $delivery;
    }

    public function fail(int $id, string $reason, int $userId): ?Delivery
    {
        return $this->change($id, ['shipping'], 'ditandai gagal', function (Delivery $d) use ($reason, $userId) {
            $d->update(['status' => 'failed']);
            $this->log($d, $userId, $reason);
        });
    }

    public function reschedule(int $id, string $date, int $userId): ?Delivery
    {
        return $this->change($id, ['failed'], 'dijadwalkan ulang', function (Delivery $d) use ($date, $userId) {
            $d->update(['status' => 'waiting', 'scheduled_date' => $date, 'shipped_at' => null]);
            $this->log($d, $userId, 'Dijadwalkan ulang ke '.Carbon::parse($date)->format('d/m/Y'));
        });
    }

    /** Dipanggil SaleService::cancel() di dalam transaksinya, setelah penjualan dikunci. */
    public function cancelForSale(int $saleId, int $userId): void
    {
        $delivery = Delivery::where('sale_id', $saleId)->lockForUpdate()->first();
        if (! $delivery || $delivery->status === 'cancelled') {
            return;
        }
        if ($delivery->status === 'shipping') {
            throw new BusinessRuleException("{$delivery->delivery_number} sedang dikirim. Tandai gagal dulu setelah barang kembali, lalu batalkan penjualannya.");
        }
        if ($delivery->status === 'delivered') {
            throw new BusinessRuleException("{$delivery->delivery_number} sudah terkirim, jadi penjualannya tidak bisa dibatalkan.");
        }
        $delivery->update(['status' => 'cancelled']);
        $this->log($delivery, $userId, 'Penjualan dibatalkan');
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = Delivery::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(Delivery::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($counts[$s] ?? 0)])->all();
    }

    private function change(int $id, array $from, string $action, callable $apply): ?Delivery
    {
        return DB::transaction(function () use ($id, $from, $action, $apply) {
            $delivery = Delivery::query()->lockForUpdate()->find($id);
            if (! $delivery) {
                return null;
            }
            if (! in_array($delivery->status, $from, true)) {
                throw new BusinessRuleException("{$delivery->delivery_number} ".self::LABELS[$delivery->status].", jadi tidak bisa {$action}. Muat ulang halaman.");
            }
            $apply($delivery);

            return $this->find($id);
        }, 3);
    }

    /** Berkas dihapus lagi bila perubahan data gagal, supaya tidak menumpuk di disk. */
    private function withPhoto(int $id, ?UploadedFile $photo, callable $save): ?Delivery
    {
        if (! $photo) {
            return $save(null);
        }
        $path = "deliveries/{$id}-".Str::lower(Str::random(16)).'.webp';
        Storage::disk('local')->put($path, WebpImage::fromUpload($photo, 1280, 75, 'photo'));
        try {
            $delivery = $save($path);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if (! $delivery) {
            Storage::disk('local')->delete($path);
        }

        return $delivery;
    }

    private function log(Delivery $delivery, int $userId, ?string $note): void
    {
        $delivery->logs()->create(['status' => $delivery->status, 'note' => $note, 'user_id' => $userId]);
    }

    private function nextNumber(): string
    {
        $prefix = 'DO-'.Carbon::now(config('pos.timezone'))->format('Ymd').'-';
        $last = Delivery::where('delivery_number', 'like', $prefix.'%')->orderByDesc('delivery_number')->value('delivery_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
