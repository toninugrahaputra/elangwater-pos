<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public static function layouts(): array
    {
        return [
            ['superadmin', ['sales_today', 'sales_month', 'profit_month', 'cash_balance', 'bank_balance', 'payables', 'opname_review', 'low_stock']],
            ['admin-toko', ['sales_today', 'cash_balance', 'bank_balance', 'payables', 'deliveries', 'purchases_pending', 'opname_review', 'low_stock']],
            ['kasir', ['my_sales', 'my_cash', 'my_non_cash', 'low_stock']],
            ['gudang', ['low_stock', 'empty_stock', 'purchases_pending', 'opname_running']],
        ];
    }

    #[DataProvider('layouts')]
    public function test_each_role_gets_its_own_cards(string $role, array $keys): void
    {
        $data = $this->actingAs($this->userWithRole($role))->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame($keys, array_column($data['cards'], 'key'));
        $this->assertSame($role === 'kasir', $data['my_sales'] !== null);
    }

    public function test_card_is_dropped_when_permission_is_missing(): void
    {
        $user = $this->userWithRole('admin-toko');
        $user->roles->first()->revokePermissionTo('payables.index');

        $cards = $this->actingAs($user->fresh())->getJson('/api/dashboard')->assertOk()->json('data.cards');

        $this->assertNotContains('payables', array_column($cards, 'key'));
    }
}
