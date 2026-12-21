<?php

namespace App\Repositories;

interface UnitRepositoryInterface
{
    public function all();

    public function find($id);

    public function create(array $data);

    public function update($id, array $data);

    public function delete($id);

    public function getQuery();

    /** Jumlah data lain yang masih memakai record ini (0 berarti aman dihapus). */
    public function usageCount($id): int;

    public function renameInProducts(string $oldName, string $newName): int;
}
