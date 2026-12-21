<?php

namespace App\Repositories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;

class UnitRepository implements UnitRepositoryInterface
{
    protected $model;

    public function __construct(Unit $unit)
    {
        $this->model = $unit;
    }

    public function all()
    {
        return $this->model->all();
    }

    public function find($id)
    {
        return $this->model->find($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $unit = $this->model->find($id);
        if ($unit) {
            $unit->update($data);
            return $unit;
        }
        return null;
    }

    public function delete($id)
    {
        return $this->model->destroy($id);
    }

    public function getQuery()
    {
        return $this->model->newQuery();
    }

    /**
     * products.unit adalah teks bebas, jadi produk dianggap memakai satuan ini
     * bila isinya sama dengan nama atau singkatan satuan (tanpa beda huruf besar kecil).
     */
    public function usageCount($id): int
    {
        $unit = $this->model->find($id);
        if (! $unit) {
            return 0;
        }

        return \App\Models\Product::whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(unit)'), [
            mb_strtolower($unit->name), mb_strtolower($unit->symbol),
        ])->count();
    }

    public function renameInProducts(string $oldName, string $newName): int
    {
        return \App\Models\Product::where('unit', $oldName)->update(['unit' => $newName]);
    }
}
