<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_is_normalized_and_unique(): void
    {
        $this->actingAs($this->userWithRole('superadmin'));

        $this->postJson('/api/customers', ['name' => 'Warung Sari', 'phone' => '+62 812-3456-7890'])
            ->assertCreated()->assertJsonPath('data.phone', '081234567890');
        $this->postJson('/api/customers', ['name' => 'Lain', 'phone' => '0812 3456 7890'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    public function test_kasir_can_search_but_not_change_or_see_sales_totals(): void
    {
        $customer = Customer::create(['name' => 'Warung Sari']);
        $this->actingAs($this->userWithRole('kasir'));

        $this->getJson('/api/customers?search=sari')->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson('/api/customers', ['name' => 'X'])->assertForbidden();
        $this->getJson("/api/customers/{$customer->id}/sales")->assertForbidden();
        $this->getJson('/api/customers/report?type=top')->assertForbidden();
    }
}
