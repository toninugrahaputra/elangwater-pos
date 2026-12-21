<?php

namespace App\Repositories;

use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Collection;

/**
 * Sengaja tanpa update dan delete: pembayaran tidak boleh diubah atau dihapus.
 */
class SupplierPaymentRepository implements SupplierPaymentRepositoryInterface
{
    public function __construct(protected SupplierPayment $model)
    {
    }

    public function create(array $data): SupplierPayment
    {
        return $this->model->create($data);
    }

    public function forPurchase(int $purchaseId): Collection
    {
        return $this->model->newQuery()
            ->with('creator:id,name')
            ->where('purchase_id', $purchaseId)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();
    }
}
