<?php

namespace App\Repositories;

use App\Models\Sale;
use Illuminate\Database\Eloquent\Builder;

interface SaleRepositoryInterface
{
    public function query(): Builder;

    public function find(int $id): ?Sale;

    public function findForUpdate(int $id): ?Sale;

    public function findByClientRef(string $ref): ?Sale;

    public function create(array $data): Sale;

    public function lastNumberWithPrefix(string $prefix): ?string;

    /** @return array<int, array{status:string, payment_method:string, count:int, total:string, discount:string}> */
    public function totalsBetween(string $from, string $to): array;
}
