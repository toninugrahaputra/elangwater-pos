<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'sku' => 'SKU-'.fake()->unique()->numerify('######'),
            'name' => 'Produk '.fake()->unique()->numerify('###'),
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'unit' => 'botol',
            'purchase_price' => 10000,
            'retail_price' => 15000,
            'wholesale_price' => 13000,
            'minimum_stock' => 0,
            'status' => 'active',
        ];
    }
}
