<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\CategoryRepositoryInterface;

class CategoryService
{
    protected $categoryRepository;

    public function __construct(CategoryRepositoryInterface $categoryRepository)
    {
        $this->categoryRepository = $categoryRepository;
    }

    public function all()
    {
        return $this->categoryRepository->all();
    }

    public function find($id)
    {
        return $this->categoryRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->categoryRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->categoryRepository->update($id, $data);
    }

    /**
     * Hapus hanya bila tidak dipakai. Aturan ini sengaja ada di aplikasi karena
     * FK di database memakai cascade dan akan menghapus produk atau stok diam-diam.
     */
    public function delete($id)
    {
        if (! $this->categoryRepository->find($id)) {
            return 0;
        }

        $used = $this->categoryRepository->usageCount($id);
        if ($used > 0) {
            throw new BusinessRuleException("Kategori tidak dapat dihapus karena masih dipakai oleh {$used} produk.");
        }

        return $this->categoryRepository->delete($id);
    }

    public function getQuery()
    {
        return $this->categoryRepository->getQuery();
    }
}