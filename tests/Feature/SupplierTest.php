<?php

namespace Tests\Feature;

use App\Models\Supplier;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsPurchases;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use BuildsPurchases;

    private function admin()
    {
        return $this->userWithRole('superadmin');
    }

    public function test_create_without_contact_person_and_code_is_generated(): void
    {
        $admin = $this->admin();

        $first = $this->actingAs($admin)->postJson('/api/suppliers', ['name' => 'PT Air Murni', 'phone' => '0811', 'email' => 'air@example.test'])
            ->assertCreated()->assertJsonPath('data.code', 'SUP-0001')->assertJsonMissingPath('data.contact_person');
        $this->actingAs($admin)->postJson('/api/suppliers', ['name' => 'CV Galon Jaya'])
            ->assertCreated()->assertJsonPath('data.code', 'SUP-0002');

        $this->assertDatabaseHas('suppliers', ['id' => $first->json('data.id'), 'name' => 'PT Air Murni']);
        $this->assertDatabaseMissing('users', ['email' => 'air@example.test']);
    }

    public function test_code_must_be_unique_and_email_valid(): void
    {
        $admin = $this->admin();
        Supplier::factory()->create(['code' => 'SUP-X']);

        $this->actingAs($admin)->postJson('/api/suppliers', ['name' => 'A', 'code' => 'SUP-X'])->assertStatus(422)->assertJsonValidationErrors('code');
        $this->actingAs($admin)->postJson('/api/suppliers', ['name' => 'A', 'email' => 'bukan-email'])->assertStatus(422)->assertJsonValidationErrors('email');
        $this->actingAs($admin)->postJson('/api/suppliers', [])->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_update_without_changing_code_is_allowed_and_search_works(): void
    {
        $admin = $this->admin();
        $s = Supplier::factory()->create(['code' => 'SUP-A', 'name' => 'Air Murni']);
        Supplier::factory()->create(['name' => 'Galon Jaya']);

        $this->actingAs($admin)->putJson("/api/suppliers/{$s->id}", ['code' => 'SUP-A', 'name' => 'Air Murni Baru'])
            ->assertOk()->assertJsonPath('data.name', 'Air Murni Baru');

        $this->actingAs($admin)->getJson('/api/suppliers?search=Galon')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($admin)->getJson('/api/suppliers/9999')->assertNotFound();
    }

    public function test_supplier_with_purchases_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $purchase = $this->makePurchase(receive: false);

        $this->actingAs($admin)->deleteJson("/api/suppliers/{$purchase->supplier_id}")
            ->assertStatus(422)->assertJsonPath('message', 'Supplier tidak dapat dihapus karena sudah memiliki 1 pembelian.');
        $this->assertDatabaseHas('suppliers', ['id' => $purchase->supplier_id]);

        $free = Supplier::factory()->create();
        $this->actingAs($admin)->deleteJson("/api/suppliers/{$free->id}")->assertOk();
    }

    public function test_purchases_foreign_key_points_to_suppliers_not_users(): void
    {
        $fk = collect(Schema::getForeignKeys('purchases'))->firstWhere('columns', ['supplier_id']);

        $this->assertSame('suppliers', $fk['foreign_table']);
        $this->assertSame('restrict', $fk['on_delete']);
    }
}
