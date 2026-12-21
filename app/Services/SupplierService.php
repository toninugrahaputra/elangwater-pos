<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\SupplierRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupplierService
{
    public function __construct(protected SupplierRepositoryInterface $supplierRepository)
    {
    }

    public function all()
    {
        return $this->supplierRepository->all();
    }

    public function find($id)
    {
        return $this->supplierRepository->find($id);
    }

    /**
     * Kode boleh dikosongkan; sistem membuat SUP-0001, SUP-0002, dan seterusnya.
     */
    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $generate = empty($data['code']);
            if ($generate) {
                $data['code'] = 'TMP-'.Str::uuid(); // sementara, diganti setelah id diketahui
            }

            $supplier = $this->supplierRepository->create($data);

            if ($generate) {
                $supplier->update(['code' => sprintf('SUP-%04d', $supplier->id)]);
            }

            return $supplier;
        });
    }

    public function update($id, array $data)
    {
        return $this->supplierRepository->update($id, $data);
    }

    /**
     * Supplier yang sudah punya pembelian tidak boleh dihapus: hutang dan riwayat
     * pembelian mengacu padanya.
     */
    public function delete($id)
    {
        if (! $this->supplierRepository->find($id)) {
            return 0;
        }

        $used = $this->supplierRepository->usageCount($id);
        if ($used > 0) {
            throw new BusinessRuleException("Supplier tidak dapat dihapus karena sudah memiliki {$used} pembelian.");
        }

        return $this->supplierRepository->delete($id);
    }

    public function getQuery()
    {
        return $this->supplierRepository->getQuery();
    }
}
