<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Repositories\PurchaseRepositoryInterface;
use App\Repositories\PurchaseReturnRepositoryInterface;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Retur pembelian ke supplier. Satu transaksi database untuk seluruh proses:
 *  - stok gudang penerima berkurang (stock_mutations bertipe keluar, referensi ke retur)
 *  - nilai retur mengurangi hutang ke supplier
 *  - payment_status pembelian dihitung ulang
 * Bila salah satu langkah gagal (mis. stok tidak cukup), semuanya dibatalkan.
 */
class PurchaseReturnService
{
    public function __construct(
        protected PurchaseReturnRepositoryInterface $returns,
        protected PurchaseRepositoryInterface $purchases,
        protected StockService $stock,
        protected PayableService $payables,
    ) {
    }

    /**
     * @param  array{purchase_id:int, return_date?:?string, notes?:?string, items:list<array{product_id:int, qty:int}>}  $data
     */
    public function create(array $data, int $userId): PurchaseReturn
    {
        return DB::transaction(function () use ($data, $userId) {
            // Kunci pembelian: dua retur bersamaan untuk pembelian yang sama diproses bergiliran,
            // sehingga batas "jumlah dibeli dikurangi retur sebelumnya" tidak bisa dilewati.
            $purchase = $this->purchases->findForUpdate($data['purchase_id']);
            abort_if(! $purchase, 404, 'Pembelian tidak ditemukan.');

            if ($purchase->status !== Purchase::STATUS_COMPLETED) {
                throw new BusinessRuleException('Hanya pembelian yang sudah diterima yang bisa diretur.');
            }

            $lines = $this->returnableLines($purchase);

            $number = $this->nextReturnNumber();
            $return = $this->returns->create([
                'return_number' => $number,
                'purchase_id' => $purchase->id,
                'return_date' => $data['return_date'] ?? now(),
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($data['items'] as $index => $item) {
                $line = $lines[$item['product_id']] ?? null;
                if (! $line) {
                    throw ValidationException::withMessages(["items.{$index}.product_id" => 'Produk ini tidak ada di pembelian tersebut.']);
                }
                if ($item['qty'] > $line['returnable']) {
                    throw ValidationException::withMessages(["items.{$index}.qty" => $line['returnable'] === 0
                        ? "{$line['name']} sudah diretur seluruhnya."
                        : "Jumlah retur {$line['name']} melebihi sisa yang bisa diretur ({$line['returnable']})."]);
                }

                // Pembulatan kumulatif: total seluruh retur satu baris persis sama dengan nilai efektif barisnya.
                $amount = Money::mulDiv($line['effective'], $line['returned'] + $item['qty'], $line['qty'])
                    - Money::mulDiv($line['effective'], $line['returned'], $line['qty']);

                $this->returns->createItem([
                    'purchase_return_id' => $return->id,
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'amount' => Money::fromCents($amount),
                ]);

                $this->stock->decrease(
                    $item['product_id'], $purchase->warehouse_id, $item['qty'],
                    'purchase_return', $return->id, $number,
                    "Retur pembelian {$purchase->invoice_number}"
                );
            }

            $this->payables->refreshPaymentStatus($purchase);

            return $this->returns->find($return->id);
        });
    }

    /**
     * Per produk pada satu pembelian: jumlah dibeli, sudah diretur, sisa yang bisa diretur,
     * dan nilai efektif baris (setelah diskon dan pajak pembelian, dalam sen).
     *
     * Nilai efektif = total pembelian dibagi rata sesuai porsi baris terhadap subtotal. Sisa
     * pembulatan dibebankan ke baris terakhir sehingga jumlah semua baris persis sama dengan total.
     *
     * @return array<int, array{product_id:int, name:string, sku:?string, qty:int, returned:int, returnable:int, effective:int}>
     */
    public function returnableLines(Purchase $purchase): array
    {
        $purchase->loadMissing('items.product');
        $returned = $this->returns->returnedQtyByProduct($purchase->id);

        $totalCents = Money::toCents($purchase->total);
        $subtotalCents = Money::toCents($purchase->subtotal);
        $items = $purchase->items->values();
        $lastIndex = $items->count() - 1;
        $assigned = 0;
        $lines = [];

        foreach ($items as $i => $item) {
            $effective = $i === $lastIndex
                ? $totalCents - $assigned
                : Money::mulDiv($totalCents, Money::toCents($item->total), $subtotalCents);
            $assigned += $effective;

            $done = $returned[$item->product_id] ?? 0;
            $lines[$item->product_id] = [
                'product_id' => $item->product_id,
                'name' => $item->product?->name ?? "Produk #{$item->product_id}",
                'sku' => $item->product?->sku,
                'qty' => (int) $item->qty,
                'returned' => $done,
                'returnable' => max(0, (int) $item->qty - $done),
                'effective' => $effective,
            ];
        }

        return $lines;
    }

    /** Untuk form retur: sisa jumlah yang bisa diretur per produk. */
    public function returnable(int $purchaseId): ?array
    {
        $purchase = $this->purchases->find($purchaseId);
        if (! $purchase) {
            return null;
        }

        return [
            'purchase' => $purchase,
            'lines' => array_values(array_map(fn ($l) => [
                'product_id' => $l['product_id'],
                'name' => $l['name'],
                'sku' => $l['sku'],
                'qty' => $l['qty'],
                'returned_qty' => $l['returned'],
                'returnable_qty' => $l['returnable'],
                // Perkiraan untuk tampilan; nilai sebenarnya dihitung server saat retur disimpan.
                'estimated_unit_amount' => Money::fromCents(Money::mulDiv($l['effective'], 1, $l['qty'])),
            ], $this->returnableLines($purchase))),
        ];
    }

    public function find(int $id): ?PurchaseReturn
    {
        return $this->returns->find($id);
    }

    public function query()
    {
        return $this->returns->query();
    }

    private function nextReturnNumber(): string
    {
        $prefix = 'RB-'.now()->format('Ymd').'-';
        $last = $this->returns->lastNumberWithPrefix($prefix);
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
