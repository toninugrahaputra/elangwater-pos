<?php

namespace App\Repositories;

use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use Illuminate\Database\Eloquent\Builder;

interface PurchaseReturnRepositoryInterface
{
    /** Query dasar dengan relasi yang dibutuhkan daftar dan detail. */
    public function query(): Builder;

    public function find(int $id): ?PurchaseReturn;

    public function create(array $data): PurchaseReturn;

    public function createItem(array $data): PurchaseReturnItem;

    /** Jumlah yang sudah diretur per produk untuk satu pembelian: [product_id => qty]. */
    public function returnedQtyByProduct(int $purchaseId): array;

    public function lastNumberWithPrefix(string $prefix): ?string;
}
