<?php

namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(protected Customer $model)
    {
    }

    public function all(): Collection
    {
        return $this->model->newQuery()->orderBy('name')->get();
    }

    public function find($id)
    {
        return $this->model->newQuery()->find($id);
    }

    public function create(array $data)
    {
        return $this->model->newQuery()->create($data);
    }

    public function update($id, array $data)
    {
        $customer = $this->find($id);
        $customer?->update($data);

        return $customer;
    }

    public function delete($id)
    {
        return (bool) $this->find($id)?->delete();
    }

    public function getQuery(): Builder
    {
        return $this->model->newQuery();
    }
}
