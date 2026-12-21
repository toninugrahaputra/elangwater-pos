<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\BrandRepositoryInterface;

class BrandService
{
    protected $brandRepository;

    public function __construct(BrandRepositoryInterface $brandRepository)
    {
        $this->brandRepository = $brandRepository;
    }

    public function all()
    {
        return $this->brandRepository->all();
    }

    public function find($id)
    {
        return $this->brandRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->brandRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->brandRepository->update($id, $data);
    }

    /**
     * Hapus hanya bila tidak dipakai. Aturan ini sengaja ada di aplikasi karena
     * FK di database memakai cascade dan akan menghapus produk atau stok diam-diam.
     */
    public function delete($id)
    {
        if (! $this->brandRepository->find($id)) {
            return 0;
        }

        $used = $this->brandRepository->usageCount($id);
        if ($used > 0) {
            throw new BusinessRuleException("Brand tidak dapat dihapus karena masih dipakai oleh {$used} produk.");
        }

        return $this->brandRepository->delete($id);
    }

    public function getQuery()
    {
        return $this->brandRepository->getQuery();
    }
}