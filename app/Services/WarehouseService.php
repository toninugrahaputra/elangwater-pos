<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\WarehouseRepositoryInterface;

class WarehouseService
{
    protected $warehouseRepository;

    public function __construct(WarehouseRepositoryInterface $warehouseRepository)
    {
        $this->warehouseRepository = $warehouseRepository;
    }

    public function all()
    {
        return $this->warehouseRepository->all();
    }

    public function find($id)
    {
        return $this->warehouseRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->warehouseRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->warehouseRepository->update($id, $data);
    }

    /**
     * Hapus hanya bila tidak dipakai. Aturan ini sengaja ada di aplikasi karena
     * FK di database memakai cascade dan akan menghapus produk atau stok diam-diam.
     */
    public function delete($id)
    {
        if (! $this->warehouseRepository->find($id)) {
            return 0;
        }

        $used = $this->warehouseRepository->usageCount($id);
        if ($used > 0) {
            throw new BusinessRuleException("Gudang tidak dapat dihapus karena masih memiliki stok, riwayat mutasi stok, atau pembelian ({$used} catatan).");
        }

        return $this->warehouseRepository->delete($id);
    }

    public function getQuery()
    {
        return $this->warehouseRepository->getQuery();
    }
}