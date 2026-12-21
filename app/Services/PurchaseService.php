<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Purchase;
use App\Repositories\PurchaseRepositoryInterface;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur status pembelian (satu arah, tidak bisa dibalik):
 *
 *   pending --terima--> completed   (menambah stok gudang tujuan lewat stock_mutations)
 *   pending --batal---> cancelled   (tanpa efek stok)
 *
 * completed dan cancelled adalah status akhir. Pembelian yang sudah diterima dikoreksi
 * dengan retur pembelian, bukan dengan membalik status, sehingga status tidak pernah
 * berubah diam-diam setelah ada stok, pembayaran, atau retur.
 */
class PurchaseService
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchaseRepository,
        protected StockService $stock,
        protected PayableService $payables,
    ) {
    }

    public function all()
    {
        return $this->purchaseRepository->all();
    }

    public function find($id)
    {
        return $this->purchaseRepository->find($id);
    }

    public function getQuery(): Builder
    {
        return $this->purchaseRepository->withDetails($this->purchaseRepository->getQuery());
    }

    public function create(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $totals = $this->totals($data['items'], $data['discount'] ?? 0, $data['tax'] ?? 0);

            $purchase = $this->purchaseRepository->create([
                'invoice_number' => $data['invoice_number'] ?? $this->nextInvoiceNumber(),
                'supplier_id' => $data['supplier_id'],
                'warehouse_id' => $data['warehouse_id'],
                'purchase_date' => $data['purchase_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
                'status' => Purchase::STATUS_PENDING,
                'created_by' => $userId,
            ]);
            $purchase->items()->createMany($totals['items']);

            if (($data['status'] ?? Purchase::STATUS_PENDING) === Purchase::STATUS_COMPLETED) {
                $this->applyReceipt($purchase);
            }

            return $this->purchaseRepository->find($purchase->id);
        });
    }

    /** Hanya pembelian pending yang boleh diubah; item diganti seluruhnya bila dikirim. */
    public function update($id, array $data): ?Purchase
    {
        return DB::transaction(function () use ($id, $data) {
            $purchase = $this->purchaseRepository->findForUpdate($id);
            if (! $purchase) {
                return null;
            }
            $this->assertPending($purchase, 'diubah');

            $items = $data['items'] ?? $purchase->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'qty' => $i->qty, 'cost_price' => $i->cost_price,
            ])->all();
            $totals = $this->totals(
                $items,
                $data['discount'] ?? $purchase->discount,
                $data['tax'] ?? $purchase->tax,
            );

            $purchase->update([
                'invoice_number' => $data['invoice_number'] ?? $purchase->invoice_number,
                'supplier_id' => $data['supplier_id'] ?? $purchase->supplier_id,
                'warehouse_id' => $data['warehouse_id'] ?? $purchase->warehouse_id,
                'purchase_date' => $data['purchase_date'] ?? $purchase->purchase_date,
                'due_date' => array_key_exists('due_date', $data) ? $data['due_date'] : $purchase->due_date,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'tax' => $totals['tax'],
                'total' => $totals['total'],
            ]);

            if (isset($data['items'])) {
                $purchase->items()->delete();
                $purchase->items()->createMany($totals['items']);
            }

            return $this->purchaseRepository->find($purchase->id);
        });
    }

    /** Terima barang: pending menjadi completed dan stok gudang bertambah. */
    public function receive($id): ?Purchase
    {
        return DB::transaction(function () use ($id) {
            $purchase = $this->purchaseRepository->findForUpdate($id);
            if (! $purchase) {
                return null;
            }
            $this->assertPending($purchase, 'diterima');
            $this->applyReceipt($purchase);

            return $this->purchaseRepository->find($purchase->id);
        });
    }

    /** Batalkan pembelian pending. Tidak ada efek stok. */
    public function cancel($id): ?Purchase
    {
        return DB::transaction(function () use ($id) {
            $purchase = $this->purchaseRepository->findForUpdate($id);
            if (! $purchase) {
                return null;
            }
            $this->assertPending($purchase, 'dibatalkan');
            $purchase->update(['status' => Purchase::STATUS_CANCELLED]);

            return $this->purchaseRepository->find($purchase->id);
        });
    }

    /** Hanya pembelian pending yang boleh dihapus; yang lain adalah catatan keuangan. */
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $purchase = $this->purchaseRepository->findForUpdate($id);
            if (! $purchase) {
                return 0;
            }
            $this->assertPending($purchase, 'dihapus');

            return $this->purchaseRepository->delete($id);
        });
    }

    private function applyReceipt(Purchase $purchase): void
    {
        if (! $purchase->warehouse_id) {
            throw new BusinessRuleException('Pembelian tanpa gudang tujuan tidak dapat diterima.');
        }

        foreach ($purchase->items()->get() as $item) {
            $this->stock->increase(
                $item->product_id,
                $purchase->warehouse_id,
                $item->qty,
                'purchase',
                $purchase->id,
                $purchase->invoice_number,
                'Penerimaan barang pembelian'
            );
        }

        $purchase->update(['status' => Purchase::STATUS_COMPLETED]);
        $this->payables->refreshPaymentStatus($purchase);
    }

    private function assertPending(Purchase $purchase, string $action): void
    {
        if ($purchase->status !== Purchase::STATUS_PENDING) {
            $label = $purchase->status === Purchase::STATUS_COMPLETED ? 'sudah diterima' : 'sudah dibatalkan';
            $hint = $purchase->status === Purchase::STATUS_COMPLETED ? ' Gunakan retur pembelian untuk koreksi.' : '';
            throw new BusinessRuleException("Pembelian {$purchase->invoice_number} {$label} dan tidak dapat {$action}.{$hint}");
        }
    }

    /**
     * Hitung subtotal, diskon, pajak, dan total dalam sen lalu kembalikan sebagai string 2 desimal.
     * Total tidak pernah diterima dari klien.
     *
     * @param  array<int, array{product_id:int, qty:int, cost_price:mixed}>  $items
     * @return array{subtotal:string, discount:string, tax:string, total:string, items:array}
     */
    private function totals(array $items, mixed $discount, mixed $tax): array
    {
        $lines = [];
        $subtotal = 0;
        foreach ($items as $item) {
            $lineCents = (int) $item['qty'] * Money::toCents($item['cost_price']);
            $subtotal += $lineCents;
            $lines[] = [
                'product_id' => $item['product_id'],
                'qty' => (int) $item['qty'],
                'cost_price' => Money::fromCents(Money::toCents($item['cost_price'])),
                'total' => Money::fromCents($lineCents),
            ];
        }

        $discountCents = Money::toCents($discount);
        $taxCents = Money::toCents($tax);

        if ($discountCents > $subtotal) {
            throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
        }

        return [
            'subtotal' => Money::fromCents($subtotal),
            'discount' => Money::fromCents($discountCents),
            'tax' => Money::fromCents($taxCents),
            'total' => Money::fromCents($subtotal - $discountCents + $taxCents),
            'items' => $lines,
        ];
    }

    /** Nomor otomatis PB-YYYYMMDD-NNNN. Kolom invoice_number unik sebagai pengaman terakhir. */
    private function nextInvoiceNumber(): string
    {
        $prefix = 'PB-'.now()->format('Ymd').'-';
        $last = $this->purchaseRepository->lastInvoiceNumberWithPrefix($prefix);
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
