<?php

namespace App\Repositories;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;

/** Sengaja tanpa delete: penjualan dibatalkan, bukan dihapus. */
class SaleRepository implements SaleRepositoryInterface
{
    public function __construct(protected Sale $model)
    {
    }

    public function query(): Builder
    {
        return $this->model->newQuery()->with(['items', 'cashier:id,name', 'canceller:id,name', 'customer:id,name,phone,address', 'delivery']);
    }

    public function find(int $id): ?Sale
    {
        return $this->query()->find($id);
    }

    public function findForUpdate(int $id): ?Sale
    {
        return $this->model->newQuery()->with('items')->lockForUpdate()->find($id);
    }

    public function findByClientRef(string $ref): ?Sale
    {
        return $this->query()->where('client_ref', $ref)->first();
    }

    public function create(array $data): Sale
    {
        return $this->model->create($data);
    }

    public function lastNumberWithPrefix(string $prefix): ?string
    {
        return $this->model->newQuery()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
    }

    public function totalsBetween(string $from, string $to): array
    {
        return $this->model->newQuery()
            ->whereBetween('sale_date', [$from, $to])
            ->groupBy('status', 'payment_method')
            ->selectRaw('status, payment_method, COUNT(*) as count, SUM(total) as total, SUM(discount) as discount')
            ->toBase()->get()
            ->map(fn ($r) => (array) $r)
            ->all();
    }
}
