<?php

namespace App\Repositories;

use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sengaja tanpa update dan delete: retur tidak boleh diubah atau dihapus.
 */
class PurchaseReturnRepository implements PurchaseReturnRepositoryInterface
{
    public function __construct(
        protected PurchaseReturn $model,
        protected PurchaseReturnItem $itemModel,
    ) {
    }

    public function query(): Builder
    {
        return $this->model->newQuery()
            ->with(['purchase.supplier', 'items.product', 'creator:id,name']);
    }

    public function find(int $id): ?PurchaseReturn
    {
        return $this->query()->find($id);
    }

    public function create(array $data): PurchaseReturn
    {
        return $this->model->create($data);
    }

    public function createItem(array $data): PurchaseReturnItem
    {
        return $this->itemModel->create($data);
    }

    public function returnedQtyByProduct(int $purchaseId): array
    {
        return $this->itemModel->newQuery()
            ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->where('purchase_returns.purchase_id', $purchaseId)
            ->groupBy('purchase_return_items.product_id')
            ->selectRaw('purchase_return_items.product_id as product_id, SUM(purchase_return_items.qty) as qty')
            ->pluck('qty', 'product_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }

    public function lastNumberWithPrefix(string $prefix): ?string
    {
        return $this->model->newQuery()
            ->where('return_number', 'like', $prefix.'%')
            ->orderByDesc('return_number')
            ->value('return_number');
    }
}
