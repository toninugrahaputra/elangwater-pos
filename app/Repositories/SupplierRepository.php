<?php

namespace App\Repositories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class SupplierRepository implements SupplierRepositoryInterface
{
    public function __construct(protected Supplier $model)
    {
    }

    public function all(): Collection
    {
        return $this->model->orderBy('name')->get();
    }

    public function find($id)
    {
        return $this->model->find($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $supplier = $this->model->find($id);
        if ($supplier) {
            $supplier->update($data);

            return $supplier;
        }

        return null;
    }

    public function delete($id)
    {
        return $this->model->destroy($id);
    }

    public function getQuery(): Builder
    {
        return $this->model->newQuery();
    }

    public function usageCount($id): int
    {
        return \App\Models\Purchase::where('supplier_id', $id)->count();
    }
}
