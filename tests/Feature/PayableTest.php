<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\PayableService;
use Illuminate\Support\Carbon;
use LogicException;
use Tests\Concerns\BuildsPurchases;
use Tests\TestCase;

class PayableTest extends TestCase
{
    use BuildsPurchases;

    private function admin(): User
    {
        return $this->userWithRole('superadmin');
    }

    private function pay(Purchase $purchase, string|int|float $amount, array $extra = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->admin())
            ->postJson("/api/purchases/{$purchase->id}/payments", array_merge(['amount' => $amount, 'method' => 'transfer'], $extra));
    }

    /** Buat retur langsung di tabel (fitur retur ada di item 5). */
    private function returnGoods(Purchase $purchase, string $amount, int $qty = 1): void
    {
        $return = PurchaseReturn::create([
            'return_number' => 'RB-TEST-'.(PurchaseReturn::count() + 1),
            'purchase_id' => $purchase->id,
            'return_date' => now(),
            'created_by' => User::factory()->create()->id,
        ]);
        PurchaseReturnItem::create([
            'purchase_return_id' => $return->id,
            'product_id' => $purchase->items()->first()->product_id,
            'qty' => $qty,
            'amount' => $amount,
        ]);
    }

    public function test_partial_then_full_payment_moves_payment_status(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]); // total 10000.00

        $this->pay($purchase, '4000')->assertCreated()
            ->assertJsonPath('data.purchase.payment_status', 'partial')
            ->assertJsonPath('data.purchase.paid_total', '4000.00')
            ->assertJsonPath('data.purchase.outstanding', '6000.00')
            ->assertJsonPath('data.payment.amount', '4000.00');

        $this->pay($purchase, '6000')->assertCreated()
            ->assertJsonPath('data.purchase.payment_status', 'paid')
            ->assertJsonPath('data.purchase.outstanding', '0.00');

        $this->assertSame('paid', $purchase->fresh()->payment_status);
        $this->assertSame(2, SupplierPayment::count());
    }

    public function test_payment_cannot_exceed_outstanding_or_be_zero_or_negative(): void
    {
        $purchase = $this->makePurchase([['qty' => 1, 'cost_price' => '1000']]);

        $this->pay($purchase, '1000.01')->assertStatus(422)->assertJsonValidationErrors('amount')
            ->assertJsonPath('errors.amount.0', 'Jumlah pembayaran (Rp 1.000,01) melebihi sisa hutang (Rp 1.000).');
        $this->pay($purchase, 0)->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->pay($purchase, -5)->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->pay($purchase, '10.123')->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/payments", ['amount' => 10])
            ->assertStatus(422)->assertJsonValidationErrors('method');

        $this->assertSame(0, SupplierPayment::count());

        $this->pay($purchase, '1000')->assertCreated();
        $this->pay($purchase, '1')->assertStatus(422)->assertJsonPath('message', "Pembelian {$purchase->invoice_number} sudah lunas.");
    }

    public function test_only_completed_purchases_can_be_paid(): void
    {
        $pending = $this->makePurchase(receive: false);
        $cancelled = $this->makePurchase(receive: false);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$cancelled->id}/cancel")->assertOk();

        $this->pay($pending, 100)->assertStatus(422)->assertJsonPath('message', 'Hanya pembelian yang sudah diterima yang bisa dibayar.');
        $this->pay($cancelled, 100)->assertStatus(422);
        $this->actingAs($this->admin())->postJson('/api/purchases/9999/payments', ['amount' => 1, 'method' => 'tunai'])->assertNotFound();
        $this->assertSame(0, SupplierPayment::count());
    }

    public function test_decimals_are_exact_across_many_small_payments(): void
    {
        // 3 x 33.33 = 99.99 persis; 0.1 + 0.2 tidak boleh melenceng.
        $purchase = $this->makePurchase([['qty' => 3, 'cost_price' => '33.33']]);
        $this->assertSame('99.99', $purchase->total);

        foreach (['33.33', '33.33'] as $amount) {
            $this->pay($purchase, $amount)->assertCreated();
        }
        $this->pay($purchase, '33.34')->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->pay($purchase, '33.33')->assertCreated()->assertJsonPath('data.purchase.outstanding', '0.00')
            ->assertJsonPath('data.purchase.payment_status', 'paid');

        $small = $this->makePurchase([['qty' => 1, 'cost_price' => '0.30']]);
        $this->pay($small, '0.1')->assertCreated();
        $this->pay($small, '0.2')->assertCreated()->assertJsonPath('data.purchase.payment_status', 'paid')
            ->assertJsonPath('data.purchase.outstanding', '0.00');
    }

    public function test_returns_reduce_outstanding_and_can_settle_a_purchase(): void
    {
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]);
        $this->pay($purchase, '7000')->assertCreated();
        $this->returnGoods($purchase, '2000');

        $this->actingAs($this->admin())->getJson("/api/purchases/{$purchase->id}")
            ->assertJsonPath('data.paid_total', '7000.00')
            ->assertJsonPath('data.returned_total', '2000.00')
            ->assertJsonPath('data.outstanding', '1000.00');

        $this->pay($purchase, '1000.01')->assertStatus(422);
        $this->pay($purchase, '1000')->assertCreated()->assertJsonPath('data.purchase.payment_status', 'paid');
    }

    public function test_refresh_after_return_marks_paid_without_any_payment(): void
    {
        $purchase = $this->makePurchase([['qty' => 2, 'cost_price' => '500']]);
        $this->returnGoods($purchase, '1000', 2);

        app(PayableService::class)->refreshPaymentStatus($purchase->fresh());

        $this->assertSame('paid', $purchase->fresh()->payment_status);
    }

    public function test_payments_and_returns_are_immutable(): void
    {
        $purchase = $this->makePurchase();
        $this->pay($purchase, 100)->assertCreated();
        $payment = SupplierPayment::first();

        $this->assertThrowsLogic(fn () => $payment->update(['amount' => 1]));
        $this->assertThrowsLogic(fn () => $payment->delete());

        $this->returnGoods($purchase, '10');
        $this->assertThrowsLogic(fn () => PurchaseReturn::first()->update(['notes' => 'x']));
        $this->assertThrowsLogic(fn () => PurchaseReturnItem::first()->delete());

        $admin = $this->admin();
        $this->actingAs($admin)->putJson("/api/purchases/{$purchase->id}/payments/{$payment->id}", ['amount' => 1])->assertStatus(404);
        $this->actingAs($admin)->deleteJson("/api/purchases/{$purchase->id}/payments/{$payment->id}")->assertStatus(404);
        $this->assertSame('100.00', $payment->fresh()->amount);
    }

    private function assertThrowsLogic(callable $fn): void
    {
        try {
            $fn();
            $this->fail('LogicException diharapkan');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_summary_splits_total_due_soon_and_overdue_per_supplier(): void
    {
        Carbon::setTestNow('2026-12-21 10:00:00');
        $a = Supplier::factory()->create(['name' => 'Air Murni']);
        $b = Supplier::factory()->create(['name' => 'Galon Jaya']);

        $this->makePurchase([['qty' => 1, 'cost_price' => '1000']], overrides: ['supplier' => $a, 'due_date' => '2026-12-10']);  // lewat
        $this->makePurchase([['qty' => 1, 'cost_price' => '2000']], overrides: ['supplier' => $a, 'due_date' => '2026-12-21']);  // hari ini
        $this->makePurchase([['qty' => 1, 'cost_price' => '4000']], overrides: ['supplier' => $a, 'due_date' => '2026-12-28']);  // batas 7 hari
        $this->makePurchase([['qty' => 1, 'cost_price' => '8000']], overrides: ['supplier' => $a, 'due_date' => '2026-12-29']);  // di luar 7 hari
        $this->makePurchase([['qty' => 1, 'cost_price' => '16000']], overrides: ['supplier' => $b]);                              // tanpa jatuh tempo
        $paid = $this->makePurchase([['qty' => 1, 'cost_price' => '500']], overrides: ['supplier' => $b, 'due_date' => '2026-12-01']);
        $this->pay($paid, 500)->assertCreated();                                                                                  // lunas, tidak dihitung
        $this->makePurchase([['qty' => 1, 'cost_price' => '999']], receive: false, overrides: ['supplier' => $b]);                // pending, tidak dihitung

        $data = $this->actingAs($this->admin())->getJson('/api/payables/summary')->assertOk()->json('data');

        $this->assertSame('Air Murni', $data['suppliers'][1]['supplier_name']);
        $this->assertSame('Galon Jaya', $data['suppliers'][0]['supplier_name']); // urut hutang terbesar
        $this->assertSame('16000.00', $data['suppliers'][0]['total_outstanding']);
        $this->assertSame('15000.00', $data['suppliers'][1]['total_outstanding']);
        $this->assertSame('6000.00', $data['suppliers'][1]['due_outstanding']);
        $this->assertSame('1000.00', $data['suppliers'][1]['overdue_outstanding']);
        $this->assertSame('31000.00', $data['totals']['total_outstanding']);
        $this->assertSame(5, $data['totals']['open_purchases']);

        $this->actingAs($this->admin())->getJson('/api/payables/summary?due_within_days=0')
            ->assertJsonPath('data.totals.due_outstanding', '2000.00');

        Carbon::setTestNow();
    }

    public function test_open_list_filters_and_ordering(): void
    {
        Carbon::setTestNow('2026-12-21');
        $s = Supplier::factory()->create(['name' => 'Air Murni']);
        $late = $this->makePurchase([['qty' => 1, 'cost_price' => '100']], overrides: ['supplier' => $s, 'due_date' => '2026-12-01']);
        $partial = $this->makePurchase([['qty' => 1, 'cost_price' => '200']], overrides: ['due_date' => '2027-01-10']);
        $this->pay($partial, 50)->assertCreated();
        $nodue = $this->makePurchase([['qty' => 1, 'cost_price' => '300']]);
        $done = $this->makePurchase([['qty' => 1, 'cost_price' => '400']]);
        $this->pay($done, 400)->assertCreated();
        $admin = $this->admin();

        $all = $this->actingAs($admin)->getJson('/api/payables')->assertOk()->assertJsonPath('meta.total', 3);
        $this->assertSame([$late->id, $partial->id, $nodue->id], array_column($all->json('data'), 'id'), 'jatuh tempo terdekat dulu, tanpa tanggal terakhir');
        $this->assertTrue($all->json('data.0.is_overdue'));
        $this->assertFalse($all->json('data.1.is_overdue'));

        $this->actingAs($admin)->getJson('/api/payables?status=overdue')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $late->id);
        $this->actingAs($admin)->getJson('/api/payables?status=partial')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $partial->id);
        $this->actingAs($admin)->getJson('/api/payables?status=unpaid')->assertJsonPath('meta.total', 2);
        $this->actingAs($admin)->getJson("/api/payables?supplier_id={$s->id}")->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson('/api/payables?search=Murni')->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson("/api/payables?search={$nodue->invoice_number}")->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson('/api/payables?status=bogus')->assertStatus(422);

        Carbon::setTestNow();
    }

    public function test_payment_history_lists_payments_in_order(): void
    {
        $purchase = $this->makePurchase();
        $this->pay($purchase, 100, ['paid_at' => '2026-12-05', 'reference' => 'TRF-2'])->assertCreated();
        $this->pay($purchase, 200, ['paid_at' => '2026-12-02', 'reference' => 'TRF-1'])->assertCreated();

        $res = $this->actingAs($this->admin())->getJson("/api/purchases/{$purchase->id}/payments")->assertOk();

        $this->assertSame(['TRF-1', 'TRF-2'], array_column($res->json('data.payments'), 'reference'));
        $this->assertSame('300.00', $res->json('data.purchase.paid_total'));
        $this->assertNotNull($res->json('data.payments.0.created_by.name'));
        $this->actingAs($this->admin())->getJson('/api/purchases/9999/payments')->assertNotFound();
    }

    public function test_permissions(): void
    {
        $purchase = $this->makePurchase();

        foreach (['kasir', 'gudang'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->getJson('/api/payables')->assertForbidden();
            $this->actingAs($user)->getJson('/api/payables/summary')->assertForbidden();
            $this->actingAs($user)->getJson("/api/purchases/{$purchase->id}/payments")->assertForbidden();
            $this->pay($purchase, 10, user: $user)->assertForbidden();
        }

        $adminToko = $this->userWithRole('admin-toko');
        $this->actingAs($adminToko)->getJson('/api/payables')->assertOk();
        $this->pay($purchase, 10, user: $adminToko)->assertCreated();
        $this->assertSame($adminToko->id, SupplierPayment::first()->created_by);
    }

    public function test_second_payment_is_checked_against_the_remaining_balance(): void
    {
        // Berurutan, bukan paralel: konkurensi nyata tidak diuji di SQLite (lockForUpdate tidak berlaku di sana).
        $purchase = $this->makePurchase([['qty' => 1, 'cost_price' => '100']]);

        $this->pay($purchase, 60)->assertCreated();
        $this->pay($purchase, 60)->assertStatus(422)->assertJsonValidationErrors('amount');

        $this->assertSame('60.00', number_format((float) SupplierPayment::sum('amount'), 2, '.', ''));
    }
}
