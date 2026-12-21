<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\UnitRepositoryInterface;

class UnitService
{
    protected $unitRepository;

    public function __construct(UnitRepositoryInterface $unitRepository)
    {
        $this->unitRepository = $unitRepository;
    }

    public function all()
    {
        return $this->unitRepository->all();
    }

    public function find($id)
    {
        return $this->unitRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->unitRepository->create($data);
    }

    public function update($id, array $data)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($id, $data) {
            $unit = $this->unitRepository->find($id);
            $oldName = $unit?->name;

            $updated = $this->unitRepository->update($id, $data);

            // products.unit menyimpan nama satuan sebagai teks, jadi ikut diganti.
            if ($updated && $oldName !== null && isset($data['name']) && $oldName !== $data['name']) {
                $this->unitRepository->renameInProducts($oldName, $data['name']);
            }

            return $updated;
        });
    }

    /**
     * Hapus hanya bila tidak dipakai. Aturan ini sengaja ada di aplikasi karena
     * FK di database memakai cascade dan akan menghapus produk atau stok diam-diam.
     */
    public function delete($id)
    {
        if (! $this->unitRepository->find($id)) {
            return 0;
        }

        $used = $this->unitRepository->usageCount($id);
        if ($used > 0) {
            throw new BusinessRuleException("Satuan tidak dapat dihapus karena masih dipakai oleh {$used} produk.");
        }

        return $this->unitRepository->delete($id);
    }

    public function getQuery()
    {
        return $this->unitRepository->getQuery();
    }
}