<?php

namespace Database\Factories;

use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Warehouse> */
class WarehouseFactory extends Factory
{
    protected $model = Warehouse::class;

    public function definition(): array
    {
        return [
            'name' => 'Gudang '.fake()->unique()->numerify('###'),
            'code' => 'WH'.fake()->unique()->numerify('####'),
            'address' => 'Jl. Contoh No. 1',
            'pic' => 'Petugas Uji',
            'phone' => '08110000000',
        ];
    }
}
