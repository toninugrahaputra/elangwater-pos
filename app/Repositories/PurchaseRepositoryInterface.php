<?php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Purchase;

interface PurchaseRepositoryInterface
{
    public function all();

    public function find($id);

    public function create(array $data);

    public function update($id, array $data);

    public function delete($id);

    public function getQuery(): Builder;

    public function findForUpdate($id);

    public function openPayablesQuery(): Builder;

    public function withDetails(Builder $query): Builder;

    public function lastInvoiceNumberWithPrefix(string $prefix): ?string;
}