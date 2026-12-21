<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Warehouse;
use App\Repositories\ProductStockRepositoryInterface;
use App\Repositories\StockMutationRepositoryInterface;

/**
 * Mengubah stok gudang sekaligus mencatat mutasinya. Selalu dipanggil di dalam
 * DB::transaction milik pemanggil, supaya stok, mutasi, dan dokumen asal
 * (pembelian, retur) berhasil atau gagal bersama.
 */
class StockService
{
    public function __construct(
        protected ProductStockRepositoryInterface $stocks,
        protected StockMutationRepositoryInterface $mutations,
    ) {
    }

    /** Barang masuk: tipe mutasi positif. */
    public function increase(int $productId, int $warehouseId, int $qty, string $referenceType, int $referenceId, ?string $referenceNumber, ?string $notes = null): void
    {
        $this->apply($productId, $warehouseId, $qty, $referenceType, $referenceId, $referenceNumber, $notes);
    }

    /** Barang keluar: tipe mutasi negatif. Ditolak bila stok tidak cukup. */
    public function decrease(int $productId, int $warehouseId, int $qty, string $referenceType, int $referenceId, ?string $referenceNumber, ?string $notes = null): void
    {
        $this->apply($productId, $warehouseId, -$qty, $referenceType, $referenceId, $referenceNumber, $notes);
    }

    private function apply(int $productId, int $warehouseId, int $delta, string $referenceType, int $referenceId, ?string $referenceNumber, ?string $notes): void
    {
        $stock = $this->stocks->lockForAdjustment($productId, $warehouseId);

        $newQty = (int) $stock->quantity + $delta;
        if ($newQty < 0) {
            $product = Product::find($productId)?->name ?? "#{$productId}";
            $warehouse = Warehouse::find($warehouseId)?->name ?? "#{$warehouseId}";
            throw new BusinessRuleException(
                "Stok {$product} di {$warehouse} tidak cukup (tersedia {$stock->quantity}, dibutuhkan ".abs($delta).').'
            );
        }

        $stock->update(['quantity' => $newQty]);

        $this->mutations->create([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity' => $delta,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reference_number' => $referenceNumber,
            'notes' => $notes,
        ]);
    }
}
