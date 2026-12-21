<?php

namespace Tests\Concerns;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\PurchaseService;

trait BuildsPurchases
{
    /**
     * Buat pembelian lewat service (jalur yang sama dengan API).
     *
     * @param  list<array{qty:int, cost_price:string|int|float, product?:Product}>  $items
     */
    protected function makePurchase(array $items = [['qty' => 10, 'cost_price' => '10000.00']], bool $receive = true, array $overrides = []): Purchase
    {
        $user = $overrides['user'] ?? User::factory()->create();
        unset($overrides['user']);

        $payload = array_merge([
            'supplier_id' => ($overrides['supplier'] ?? Supplier::factory()->create())->id,
            'warehouse_id' => ($overrides['warehouse'] ?? Warehouse::factory()->create())->id,
            'purchase_date' => '2026-12-01',
            'items' => array_map(fn ($i) => [
                'product_id' => ($i['product'] ?? Product::factory()->create())->id,
                'qty' => $i['qty'],
                'cost_price' => $i['cost_price'],
            ], $items),
        ], array_diff_key($overrides, ['supplier' => 1, 'warehouse' => 1]));

        $purchase = app(PurchaseService::class)->create($payload, $user->id);

        return $receive ? app(PurchaseService::class)->receive($purchase->id) : $purchase;
    }
}
