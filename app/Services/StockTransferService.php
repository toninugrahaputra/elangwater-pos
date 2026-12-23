<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Alur: sent --terima--> received
 *       sent --batalkan--> cancelled
 *
 * Stok gudang asal berkurang saat dikirim, stok gudang tujuan bertambah saat diterima sebanyak
 * yang benar-benar datang. Kekurangannya tetap tercatat di transfer. Pembatalan mengembalikan
 * seluruh stok ke gudang asal.
 */
class StockTransferService
{
    public const LABELS = ['sent' => 'masih dalam perjalanan', 'received' => 'sudah diterima', 'cancelled' => 'sudah dibatalkan'];

    private const RELATIONS = ['fromWarehouse:id,name', 'toWarehouse:id,name', 'sender:id,name', 'closer:id,name', 'items'];

    public function __construct(protected StockService $stock)
    {
    }

    public function query()
    {
        return StockTransfer::query()->with(self::RELATIONS);
    }

    public function find(int $id): ?StockTransfer
    {
        return $this->query()->find($id);
    }

    /** @param  array{from_warehouse_id:int, to_warehouse_id:int, notes?:?string, items:list<array{product_id:int, qty:int}>}  $data */
    public function send(array $data, int $userId): StockTransfer
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $this->store($data, $userId), 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    private function store(array $data, int $userId): StockTransfer
    {
        // Urutan kunci stok sama dengan penjualan dan opname supaya tidak saling menunggu.
        $lines = collect($data['items'])->sortBy('product_id')->values();
        $products = Product::query()->whereIn('id', $lines->pluck('product_id'))->get(['id', 'name', 'sku', 'unit'])->keyBy('id');
        $transfer = StockTransfer::create([
            'transfer_number' => $this->nextNumber(),
            'from_warehouse_id' => $data['from_warehouse_id'],
            'to_warehouse_id' => $data['to_warehouse_id'],
            'status' => 'sent',
            'notes' => $data['notes'] ?? null,
            'sent_by' => $userId,
        ]);
        $note = 'Transfer ke '.Warehouse::whereKey($data['to_warehouse_id'])->value('name');
        foreach ($lines as $line) {
            $product = $products[$line['product_id']];
            $transfer->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku,
                'unit' => $product->unit, 'qty' => $line['qty'],
            ]);
            $this->stock->decrease($product->id, $transfer->from_warehouse_id, (int) $line['qty'], 'transfer_out', $transfer->id, $transfer->transfer_number, $note);
        }

        return $this->find($transfer->id);
    }

    /** @param  array<int, int>  $received  jumlah datang per id baris transfer */
    public function receive(int $id, array $received, ?string $note, int $userId): ?StockTransfer
    {
        return $this->change($id, 'diterima', function (StockTransfer $transfer) use ($received, $note, $userId) {
            $items = $transfer->items()->get();
            foreach ($items as $item) {
                if (! array_key_exists($item->id, $received)) {
                    throw new BusinessRuleException("Isi jumlah diterima untuk {$item->product_name}.");
                }
                if ($received[$item->id] > $item->qty) {
                    throw new BusinessRuleException("{$item->product_name} yang diterima tidak boleh lebih dari yang dikirim ({$item->qty}).");
                }
            }
            if ($items->sum(fn ($i) => $received[$i->id]) === 0) {
                throw new BusinessRuleException('Tidak ada barang yang diterima. Batalkan transfer supaya stok kembali ke gudang asal.');
            }
            if (! $note && $items->contains(fn ($i) => $received[$i->id] !== $i->qty)) {
                throw new BusinessRuleException('Jumlah diterima berbeda dari yang dikirim. Tulis alasannya di catatan.');
            }

            $origin = 'Transfer dari '.$transfer->fromWarehouse->name;
            foreach ($items->sortBy('product_id') as $item) {
                $qty = $received[$item->id];
                $item->update(['received_qty' => $qty]);
                if ($qty > 0) {
                    $this->stock->increase($item->product_id, $transfer->to_warehouse_id, $qty, 'transfer_in', $transfer->id, $transfer->transfer_number, $origin);
                }
            }
            $transfer->update(['status' => 'received', 'closed_by' => $userId, 'closed_at' => now(), 'closing_note' => $note]);
        });
    }

    public function cancel(int $id, string $note, int $userId): ?StockTransfer
    {
        return $this->change($id, 'dibatalkan', function (StockTransfer $transfer) use ($note, $userId) {
            foreach ($transfer->items()->get()->sortBy('product_id') as $item) {
                $this->stock->increase($item->product_id, $transfer->from_warehouse_id, $item->qty, 'transfer_cancel', $transfer->id, $transfer->transfer_number, "Transfer dibatalkan: {$note}");
            }
            $transfer->update(['status' => 'cancelled', 'closed_by' => $userId, 'closed_at' => now(), 'closing_note' => $note]);
        });
    }

    private function change(int $id, string $action, callable $apply): ?StockTransfer
    {
        return DB::transaction(function () use ($id, $action, $apply) {
            $transfer = StockTransfer::query()->lockForUpdate()->find($id);
            if (! $transfer) {
                return null;
            }
            if ($transfer->status !== 'sent') {
                throw new BusinessRuleException("{$transfer->transfer_number} ".self::LABELS[$transfer->status].", jadi tidak bisa {$action}. Muat ulang halaman.");
            }
            $apply($transfer);

            return $this->find($id);
        }, 3);
    }

    private function nextNumber(): string
    {
        $prefix = 'TF-'.Carbon::now(config('pos.timezone'))->format('Ymd').'-';
        $last = StockTransfer::where('transfer_number', 'like', $prefix.'%')->orderByDesc('transfer_number')->value('transfer_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
