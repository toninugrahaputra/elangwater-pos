<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\StockMutation;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\StockService;
use RuntimeException;
use Tests\Concerns\BuildsPurchases;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use BuildsPurchases;

    private function payload(array $override = []): array
    {
        return array_merge([
            'supplier_id' => Supplier::factory()->create()->id,
            'warehouse_id' => Warehouse::factory()->create()->id,
            'purchase_date' => '2026-12-01',
            'items' => [['product_id' => Product::factory()->create()->id, 'qty' => 10, 'cost_price' => 10000]],
        ], $override);
    }

    private function admin()
    {
        return $this->userWithRole('superadmin');
    }

    public function test_totals_are_computed_by_the_server_with_exact_decimals(): void
    {
        $p1 = Product::factory()->create();
        $p2 = Product::factory()->create();

        $response = $this->actingAs($this->admin())->postJson('/api/purchases', $this->payload([
            'items' => [
                ['product_id' => $p1->id, 'qty' => 3, 'cost_price' => '33.33'],
                ['product_id' => $p2->id, 'qty' => 2, 'cost_price' => 10.10],
            ],
            'discount' => '0.19',
            'tax' => 12,
            // Nilai berikut harus diabaikan server.
            'subtotal' => 1, 'total' => 1, 'payment_status' => 'paid',
        ]))->assertCreated();

        $response->assertJsonPath('data.subtotal', '120.19')
            ->assertJsonPath('data.discount', '0.19')
            ->assertJsonPath('data.tax', '12.00')
            ->assertJsonPath('data.total', '132.00')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.outstanding', '132.00')
            ->assertJsonPath('data.items.0.total', '99.99')
            ->assertJsonPath('data.items.1.total', '20.20');
    }

    public function test_invoice_numbers_are_sequential_per_day(): void
    {
        $admin = $this->admin();
        $a = $this->actingAs($admin)->postJson('/api/purchases', $this->payload())->json('data.invoice_number');
        $b = $this->actingAs($admin)->postJson('/api/purchases', $this->payload())->json('data.invoice_number');

        $prefix = 'PB-'.now()->format('Ymd').'-';
        $this->assertSame($prefix.'0001', $a);
        $this->assertSame($prefix.'0002', $b);
    }

    public function test_pending_purchase_does_not_touch_stock(): void
    {
        $purchase = $this->makePurchase(receive: false);

        $this->assertSame(0, ProductStock::count());
        $this->assertSame(0, StockMutation::count());
        $this->assertSame('pending', $purchase->status);
    }

    public function test_receiving_adds_stock_and_records_mutation_references(): void
    {
        $product = Product::factory()->create();
        $warehouse = Warehouse::factory()->create();
        ProductStock::create(['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'quantity' => 5]);
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '10000', 'product' => $product]], receive: false, overrides: ['warehouse' => $warehouse]);

        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/receive")
            ->assertOk()->assertJsonPath('data.status', 'completed');

        $this->assertSame(15, (int) ProductStock::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->value('quantity'));
        $this->assertDatabaseHas('stock_mutations', [
            'product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'quantity' => 10,
            'reference_type' => 'purchase', 'reference_id' => $purchase->id, 'reference_number' => $purchase->invoice_number,
        ]);
    }

    public function test_creating_with_status_completed_receives_immediately(): void
    {
        $payload = $this->payload(['status' => 'completed']);

        $this->actingAs($this->admin())->postJson('/api/purchases', $payload)
            ->assertCreated()->assertJsonPath('data.status', 'completed');

        $this->assertSame(10, (int) ProductStock::sum('quantity'));
        $this->assertSame(1, StockMutation::count());
    }

    public function test_status_is_one_way_and_cannot_be_flipped(): void
    {
        $admin = $this->admin();
        $completed = $this->makePurchase();
        $cancelled = $this->makePurchase(receive: false);
        $this->actingAs($admin)->postJson("/api/purchases/{$cancelled->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');

        $this->actingAs($admin)->postJson("/api/purchases/{$completed->id}/receive")->assertStatus(422);
        $this->actingAs($admin)->postJson("/api/purchases/{$completed->id}/cancel")->assertStatus(422)
            ->assertJsonPath('message', "Pembelian {$completed->invoice_number} sudah diterima dan tidak dapat dibatalkan. Gunakan retur pembelian untuk koreksi.");
        $this->actingAs($admin)->postJson("/api/purchases/{$cancelled->id}/receive")->assertStatus(422);
        $this->actingAs($admin)->postJson("/api/purchases/{$cancelled->id}/cancel")->assertStatus(422);

        // Status tidak bisa diubah diam-diam lewat PUT.
        $this->actingAs($admin)->putJson("/api/purchases/{$completed->id}", ['status' => 'cancelled'])->assertStatus(422);
        $this->assertSame('completed', $completed->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    public function test_cancelled_purchase_has_no_stock_effect_and_is_not_payable(): void
    {
        $purchase = $this->makePurchase(receive: false);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/cancel")->assertOk();

        $this->assertSame(0, StockMutation::count());
        $this->assertSame(0, ProductStock::count());
    }

    public function test_only_pending_purchase_can_be_edited_or_deleted(): void
    {
        $admin = $this->admin();
        $pending = $this->makePurchase(receive: false);
        $newItem = Product::factory()->create();

        $this->actingAs($admin)->putJson("/api/purchases/{$pending->id}", [
            'items' => [['product_id' => $newItem->id, 'qty' => 4, 'cost_price' => '2500.50']],
            'discount' => 100,
        ])->assertOk()->assertJsonPath('data.subtotal', '10002.00')->assertJsonPath('data.total', '9902.00')
            ->assertJsonCount(1, 'data.items');
        $this->assertDatabaseCount('purchase_items', 1);

        $this->actingAs($admin)->deleteJson("/api/purchases/{$pending->id}")->assertOk();
        $this->assertDatabaseMissing('purchases', ['id' => $pending->id]);

        $completed = $this->makePurchase();
        $this->actingAs($admin)->putJson("/api/purchases/{$completed->id}", ['discount' => 1])->assertStatus(422);
        $this->actingAs($admin)->deleteJson("/api/purchases/{$completed->id}")->assertStatus(422);
        $this->assertDatabaseHas('purchases', ['id' => $completed->id]);
    }

    public function test_receiving_is_atomic_when_a_later_item_fails(): void
    {
        $purchase = $this->makePurchase([
            ['qty' => 5, 'cost_price' => '1000'],
            ['qty' => 5, 'cost_price' => '1000'],
        ], receive: false);

        $calls = 0;
        $this->mock(StockService::class, function ($mock) use (&$calls) {
            $mock->shouldReceive('increase')->andReturnUsing(function () use (&$calls) {
                if (++$calls === 2) {
                    throw new RuntimeException('gagal di item kedua');
                }
            });
        });

        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/receive")->assertStatus(500);

        $this->assertSame('pending', $purchase->fresh()->status, 'status harus kembali ke pending');
        $this->assertSame(2, $calls);
    }

    public function test_real_stock_changes_roll_back_with_the_purchase_status(): void
    {
        $purchase = $this->makePurchase([['qty' => 5, 'cost_price' => '1000'], ['qty' => 5, 'cost_price' => '1000']], receive: false);
        $secondProduct = $purchase->items()->orderByDesc('id')->first()->product_id;

        // Kegagalan nyata di database: insert stok untuk produk kedua ditolak oleh pemicu.
        \DB::unprepared("CREATE TRIGGER fail_second_stock BEFORE INSERT ON product_stocks WHEN NEW.product_id = {$secondProduct} BEGIN SELECT RAISE(ABORT, 'stok ditolak'); END");

        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/receive")->assertStatus(500);

        $this->assertSame('pending', $purchase->fresh()->status);
        $this->assertSame(0, StockMutation::count(), 'mutasi item pertama harus ikut dibatalkan');
        $this->assertSame(0, (int) ProductStock::sum('quantity'), 'stok item pertama harus ikut dibatalkan');
    }

    public function test_validation_rules(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create();

        $this->actingAs($admin)->postJson('/api/purchases', [])->assertStatus(422)
            ->assertJsonValidationErrors(['supplier_id', 'warehouse_id', 'purchase_date', 'items']);

        $this->actingAs($admin)->postJson('/api/purchases', $this->payload([
            'items' => [['product_id' => $product->id, 'qty' => 0, 'cost_price' => '1.005']],
        ]))->assertStatus(422)->assertJsonValidationErrors(['items.0.qty', 'items.0.cost_price']);

        $this->actingAs($admin)->postJson('/api/purchases', $this->payload([
            'items' => [
                ['product_id' => $product->id, 'qty' => 1, 'cost_price' => 1],
                ['product_id' => $product->id, 'qty' => 1, 'cost_price' => 1],
            ],
        ]))->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');

        $this->actingAs($admin)->postJson('/api/purchases', $this->payload(['due_date' => '2026-11-01']))
            ->assertStatus(422)->assertJsonValidationErrors('due_date');

        $this->actingAs($admin)->postJson('/api/purchases', $this->payload(['discount' => 999999999]))
            ->assertStatus(422)->assertJsonValidationErrors('discount');

        $this->actingAs($admin)->postJson('/api/purchases', $this->payload(['supplier_id' => 9999]))
            ->assertStatus(422)->assertJsonValidationErrors('supplier_id');

        $this->assertDatabaseCount('purchases', 0);
    }

    public function test_list_search_filters_and_show(): void
    {
        $admin = $this->admin();
        $supplier = Supplier::factory()->create(['name' => 'Air Murni']);
        $a = $this->makePurchase(overrides: ['supplier' => $supplier]);
        $this->makePurchase(receive: false);

        $this->actingAs($admin)->getJson('/api/purchases')->assertOk()->assertJsonPath('meta.total', 2);
        $this->actingAs($admin)->getJson('/api/purchases?search=Murni')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson('/api/purchases?status=completed')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson("/api/purchases?supplier_id={$supplier->id}")->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson('/api/purchases?date_from=2027-01-01')->assertOk()->assertJsonPath('meta.total', 0);

        $this->actingAs($admin)->getJson("/api/purchases/{$a->id}")->assertOk()
            ->assertJsonPath('data.invoice_number', $a->invoice_number)->assertJsonPath('data.warehouse.id', $a->warehouse_id)
            ->assertJsonPath('data.items.0.qty', 10);
        $this->actingAs($admin)->getJson('/api/purchases/9999')->assertNotFound();
    }

    public function test_permissions_for_receive_cancel_and_create(): void
    {
        $pending = $this->makePurchase(receive: false);
        $adminToko = $this->userWithRole('admin-toko');

        $this->actingAs($adminToko)->postJson("/api/purchases/{$pending->id}/cancel")->assertForbidden();
        $this->actingAs($adminToko)->postJson('/api/purchases', $this->payload())->assertForbidden();
        $this->actingAs($this->userWithRole('kasir'))->postJson("/api/purchases/{$pending->id}/receive")->assertForbidden();
        $this->actingAs($this->userWithRole('gudang'))->postJson("/api/purchases/{$pending->id}/receive")->assertForbidden();
        $this->actingAs($adminToko)->postJson("/api/purchases/{$pending->id}/receive")->assertOk();
    }

    public function test_cannot_delete_warehouse_used_only_by_a_pending_purchase(): void
    {
        $pending = $this->makePurchase(receive: false);

        $this->actingAs($this->admin())->deleteJson("/api/warehouses/{$pending->warehouse_id}")->assertStatus(422);
        $this->assertDatabaseHas('warehouses', ['id' => $pending->warehouse_id]);
    }

    public function test_cannot_delete_warehouse_that_has_purchases(): void
    {
        $purchase = $this->makePurchase();

        $this->actingAs($this->admin())->deleteJson("/api/warehouses/{$purchase->warehouse_id}")->assertStatus(422);
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertInstanceOf(Purchase::class, Purchase::find($purchase->id));
    }
}
