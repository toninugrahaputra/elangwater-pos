<?php

namespace App\Repositories;

interface StockMutationRepositoryInterface
{
    /** @param string|null $type incoming, outgoing, atau transfer; null untuk semua mutasi. */
    public function all(?string $type = null);

    public function find($id);

    public function create(array $data);

    public function update($id, array $data);

    public function delete($id);
}