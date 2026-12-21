<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\StockService;
use RuntimeException;
use Tests\Concerns\BuildsPurchases;
use Tests\TestCase;

class PurchaseReturnTest extends TestCase
{
    use BuildsPurchases;

    private function admin(): User
    {
        return $this->userWithRole('superadmin');
    }

    private function stockOf(Purchase $purchase, ?int $productId = null): int
    {
        $productId ??= $purchase->items()->first()->product_id;

        return (int) ProductStock::where('product_id', $productId)->where('warehouse_id', $purchase->warehouse_id)->value('quantity');
    }

    private function doReturn(Purchase $purchase, array $items, array $extra = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->admin())->postJson('/api/purchase-returns', array_merge([
            'purchase_id' => $purchase->id,
            'items' => $items,
        ], $extra));
    }

    public function test_return_reduces_stock_records_mutation_and_lowers_the_debt(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]); // total 10000.00
        $productId = $purchase->items()->first()->product_id;
        $this->assertSame(10, $this->stockOf($purchase));

        $res = $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 4]], ['notes' => 'Botol bocor'])
            ->assertCreated()
            ->assertJsonPath('data.return_number', 'RB-'.now()->format('Ymd').'-0001')
            ->assertJsonPath('data.total_amount', '4000.00')
            ->assertJsonPath('data.items.0.qty', 4)
            ->assertJsonPath('data.items.0.amount', '4000.00')
            ->assertJsonPath('data.purchase.invoice_number', $purchase->invoice_number)
            ->assertJsonPath('data.notes', 'Botol bocor');

        $this->assertSame(6, $this->stockOf($purchase));
        $this->assertDatabaseHas('stock_mutations', [
            'product_id' => $productId, 'warehouse_id' => $purchase->warehouse_id, 'quantity' => -4,
            'reference_type' => 'purchase_return', 'reference_id' => $res->json('data.id'), 'reference_number' => $res->json('data.return_number'),
        ]);

        $this->actingAs($this->admin())->getJson("/api/purchases/{$purchase->id}")
            ->assertJsonPath('data.returned_total', '4000.00')
            ->assertJsonPath('data.outstanding', '6000.00')
            ->assertJsonPath('data.payment_status', 'partial');
    }

    public function test_client_supplied_amount_is_ignored(): void
    {
        $purchase = $this->makePurchase([['qty' => 2, 'cost_price' => '500']]);
        $productId = $purchase->items()->first()->product_id;

        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 1, 'amount' => '999999']], ['amount' => 1])
            ->assertCreated()->assertJsonPath('data.items.0.amount', '500.00');
    }

    public function test_returning_everything_in_pieces_equals_the_purchase_total_exactly(): void
    {
        // Subtotal 107.06, diskon 0.50, pajak 5.00 => total 111.56. Baris tidak habis dibagi.
        $a = Product::factory()->create();
        $b = Product::factory()->create();
        $purchase = $this->makePurchase([
            ['qty' => 3, 'cost_price' => '33.33', 'product' => $a],
            ['qty' => 7, 'cost_price' => '1.01', 'product' => $b],
        ], overrides: ['discount' => '0.50', 'tax' => '5.00']);
        $this->assertSame('111.56', $purchase->total);

        $this->doReturn($purchase, [['product_id' => $a->id, 'qty' => 1]])->assertCreated();
        $this->doReturn($purchase, [['product_id' => $a->id, 'qty' => 1], ['product_id' => $b->id, 'qty' => 3]])->assertCreated();
        $this->doReturn($purchase, [['product_id' => $a->id, 'qty' => 1], ['product_id' => $b->id, 'qty' => 4]])->assertCreated();

        $this->actingAs($this->admin())->getJson("/api/purchases/{$purchase->id}")
            ->assertJsonPath('data.returned_total', '111.56')
            ->assertJsonPath('data.outstanding', '0.00')
            ->assertJsonPath('data.payment_status', 'paid');

        $cents = PurchaseReturnItem::all()->sum(fn ($i) => (int) round(((float) $i->amount) * 100));
        $this->assertSame(11156, $cents);
        $this->assertSame(0, $this->stockOf($purchase, $a->id));
        $this->assertSame(0, $this->stockOf($purchase, $b->id));
    }

    public function test_quantity_cannot_exceed_purchased_minus_previous_returns(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]);
        $productId = $purchase->items()->first()->product_id;

        $over = $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 11]])
            ->assertStatus(422)->assertJsonValidationErrors('items.0.qty');
        $this->assertStringContainsString('melebihi sisa yang bisa diretur (10)', $over->json('errors')['items.0.qty'][0]);

        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 4]])->assertCreated();
        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 7]])->assertStatus(422)->assertJsonValidationErrors('items.0.qty');
        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 6]])->assertCreated();
        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 1]])->assertStatus(422)->assertJsonValidationErrors('items.0.qty');

        $this->assertSame(2, PurchaseReturn::count());
        $this->assertSame(0, $this->stockOf($purchase));
    }

    public function test_product_must_belong_to_the_purchase(): void
    {
        $purchase = $this->makePurchase();
        $other = Product::factory()->create();

        $this->doReturn($purchase, [['product_id' => $other->id, 'qty' => 1]])->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');
        $this->assertSame(0, PurchaseReturn::count());
    }

    public function test_only_completed_purchases_can_be_returned(): void
    {
        $pending = $this->makePurchase(receive: false);
        $cancelled = $this->makePurchase(receive: false);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$cancelled->id}/cancel")->assertOk();

        foreach ([$pending, $cancelled] as $purchase) {
            $this->doReturn($purchase, [['product_id' => $purchase->items()->first()->product_id, 'qty' => 1]])
                ->assertStatus(422)->assertJsonPath('message', 'Hanya pembelian yang sudah diterima yang bisa diretur.');
        }
        $this->assertSame(0, PurchaseReturn::count());
    }

    public function test_insufficient_stock_is_rejected_and_nothing_is_saved(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]);
        $productId = $purchase->items()->first()->product_id;
        // Sebagian barang sudah terjual/keluar: stok tinggal 2.
        ProductStock::where('product_id', $productId)->update(['quantity' => 2]);
        $mutationsBefore = StockMutation::count();

        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 4]])
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'tidak cukup (tersedia 2, dibutuhkan 4)'));

        $this->assertSame(2, $this->stockOf($purchase));
        $this->assertSame(0, PurchaseReturn::count());
        $this->assertSame(0, PurchaseReturnItem::count());
        $this->assertSame($mutationsBefore, StockMutation::count());
        $this->assertSame('unpaid', $purchase->fresh()->payment_status);
    }

    public function test_second_item_failing_rolls_back_the_first_item(): void
    {
        $a = Product::factory()->create();
        $b = Product::factory()->create();
        $purchase = $this->makePurchase([
            ['qty' => 5, 'cost_price' => '100', 'product' => $a],
            ['qty' => 5, 'cost_price' => '100', 'product' => $b],
        ]);
        ProductStock::where('product_id', $b->id)->update(['quantity' => 1]);
        $mutationsBefore = StockMutation::count();

        $this->doReturn($purchase, [['product_id' => $a->id, 'qty' => 3], ['product_id' => $b->id, 'qty' => 3]])->assertStatus(422);

        $this->assertSame(5, $this->stockOf($purchase, $a->id), 'stok item pertama harus kembali');
        $this->assertSame(0, PurchaseReturn::count());
        $this->assertSame($mutationsBefore, StockMutation::count());
    }

    public function test_unexpected_failure_midway_rolls_everything_back(): void
    {
        $purchase = $this->makePurchase([['qty' => 5, 'cost_price' => '100']]);
        $productId = $purchase->items()->first()->product_id;
        $this->mock(StockService::class, fn ($m) => $m->shouldReceive('decrease')->andThrow(new RuntimeException('gagal')));

        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 1]])->assertStatus(500);

        $this->assertSame(0, PurchaseReturn::count());
        $this->assertSame(0, PurchaseReturnItem::count());
    }

    public function test_return_after_full_payment_leaves_a_credit_and_blocks_further_payment(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/payments", ['amount' => '10000', 'method' => 'transfer'])->assertCreated();
        $this->assertSame('paid', $purchase->fresh()->payment_status);

        $this->doReturn($purchase, [['product_id' => $purchase->items()->first()->product_id, 'qty' => 4]])->assertCreated();

        $this->actingAs($this->admin())->getJson("/api/purchases/{$purchase->id}")
            ->assertJsonPath('data.outstanding', '-4000.00')->assertJsonPath('data.payment_status', 'paid');
        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/payments", ['amount' => '1', 'method' => 'tunai'])->assertStatus(422);
    }

    public function test_returns_appear_in_the_payables_summary(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]);
        $this->doReturn($purchase, [['product_id' => $purchase->items()->first()->product_id, 'qty' => 10]])->assertCreated();

        // Retur penuh melunasi pembelian: tidak ada lagi di daftar hutang.
        $this->actingAs($this->admin())->getJson('/api/payables')->assertJsonPath('meta.total', 0);
        $this->actingAs($this->admin())->getJson('/api/payables/summary')->assertJsonPath('data.totals.total_outstanding', '0.00');
    }

    public function test_validation_rules(): void
    {
        $purchase = $this->makePurchase();
        $productId = $purchase->items()->first()->product_id;
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/api/purchase-returns', [])->assertStatus(422)->assertJsonValidationErrors(['purchase_id', 'items']);
        $this->actingAs($admin)->postJson('/api/purchase-returns', ['purchase_id' => 9999, 'items' => [['product_id' => $productId, 'qty' => 1]]])
            ->assertStatus(422)->assertJsonValidationErrors('purchase_id');
        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 0]])->assertStatus(422)->assertJsonValidationErrors('items.0.qty');
        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 1.5]])->assertStatus(422)->assertJsonValidationErrors('items.0.qty');
        $this->doReturn($purchase, [['product_id' => $productId, 'qty' => 1], ['product_id' => $productId, 'qty' => 1]])
            ->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');
        $this->assertSame(0, PurchaseReturn::count());
    }

    public function test_returns_cannot_be_edited_or_deleted(): void
    {
        $purchase = $this->makePurchase();
        $id = $this->doReturn($purchase, [['product_id' => $purchase->items()->first()->product_id, 'qty' => 1]])->json('data.id');
        $admin = $this->admin();

        $this->actingAs($admin)->putJson("/api/purchase-returns/{$id}", ['notes' => 'x'])->assertStatus(405);
        $this->actingAs($admin)->patchJson("/api/purchase-returns/{$id}", ['notes' => 'x'])->assertStatus(405);
        $this->actingAs($admin)->deleteJson("/api/purchase-returns/{$id}")->assertStatus(405);

        try {
            PurchaseReturn::find($id)->delete();
            $this->fail('LogicException diharapkan');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('Koreksi dengan retur baru', $e->getMessage());
        }
        $this->assertSame(1, PurchaseReturn::count());
    }

    public function test_list_show_filters_and_returnable_endpoint(): void
    {
        $admin = $this->admin();
        $a = $this->makePurchase([['qty' => 5, 'cost_price' => '100']]);
        $b = $this->makePurchase([['qty' => 5, 'cost_price' => '100']]);
        $this->doReturn($a, [['product_id' => $a->items()->first()->product_id, 'qty' => 2]])->assertCreated();
        $second = $this->doReturn($b, [['product_id' => $b->items()->first()->product_id, 'qty' => 1]])->assertCreated();

        $this->actingAs($admin)->getJson('/api/purchase-returns')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.return_number', $second->json('data.return_number'));
        $this->actingAs($admin)->getJson("/api/purchase-returns?purchase_id={$a->id}")->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson("/api/purchase-returns?supplier_id={$b->supplier_id}")->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson("/api/purchase-returns?search={$a->invoice_number}")->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson('/api/purchase-returns?date_from=2999-01-01')->assertJsonPath('meta.total', 0);
        $this->actingAs($admin)->getJson('/api/purchase-returns/'.$second->json('data.id'))->assertOk()->assertJsonPath('data.items.0.qty', 1);
        $this->actingAs($admin)->getJson('/api/purchase-returns/9999')->assertNotFound();

        $this->actingAs($admin)->getJson("/api/purchases/{$a->id}/returnable")->assertOk()
            ->assertJsonPath('data.lines.0.qty', 5)->assertJsonPath('data.lines.0.returned_qty', 2)
            ->assertJsonPath('data.lines.0.returnable_qty', 3)->assertJsonPath('data.lines.0.estimated_unit_amount', '100.00');
        $this->actingAs($admin)->getJson('/api/purchases/9999/returnable')->assertNotFound();
    }

    public function test_permissions(): void
    {
        $purchase = $this->makePurchase();
        $items = [['product_id' => $purchase->items()->first()->product_id, 'qty' => 1]];

        $kasir = $this->userWithRole('kasir');
        $this->actingAs($kasir)->getJson('/api/purchase-returns')->assertForbidden();
        $this->doReturn($purchase, $items, user: $kasir)->assertForbidden();

        // Gudang boleh melihat daftar, tidak boleh membuat retur.
        $gudang = $this->userWithRole('gudang');
        $this->actingAs($gudang)->getJson('/api/purchase-returns')->assertOk();
        $this->doReturn($purchase, $items, user: $gudang)->assertForbidden();
        $this->actingAs($gudang)->getJson("/api/purchases/{$purchase->id}/returnable")->assertForbidden();

        $adminToko = $this->userWithRole('admin-toko');
        $this->doReturn($purchase, $items, user: $adminToko)->assertCreated();
        $this->assertSame($adminToko->id, PurchaseReturn::first()->created_by);
    }

    public function test_return_numbers_are_sequential_per_day(): void
    {
        $purchase = $this->makePurchase([['qty' => 5, 'cost_price' => '100']]);
        $items = [['product_id' => $purchase->items()->first()->product_id, 'qty' => 1]];
        $prefix = 'RB-'.now()->format('Ymd').'-';

        $this->assertSame($prefix.'0001', $this->doReturn($purchase, $items)->json('data.return_number'));
        $this->assertSame($prefix.'0002', $this->doReturn($purchase, $items)->json('data.return_number'));
    }
}
