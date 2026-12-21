<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Supplier> */
class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        $n = fake()->unique()->numerify('####');

        return [
            'code' => "SUP-$n",
            'name' => "Supplier $n",
            'phone' => '08120000000',
            'email' => "supplier$n@example.test",
            'address' => 'Jl. Supplier No. 1',
            'notes' => null,
        ];
    }
}
