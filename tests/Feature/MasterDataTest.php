<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\Warehouse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * CRUD API kategori, brand, satuan, dan gudang beserta aturan bisnisnya.
 */
class MasterDataTest extends TestCase
{
    /** [path, model, payload valid, nama field unik, payload ubah] */
    public static function entities(): array
    {
        return [
            'kategori' => ['categories', Category::class, ['name' => 'Air Galon', 'description' => 'Galon isi ulang'], 'name', ['name' => 'Air Galon Besar']],
            'brand' => ['brands', Brand::class, ['name' => 'Elang', 'description' => 'Merek sendiri'], 'name', ['name' => 'Elang Premium']],
            'satuan' => ['units', Unit::class, ['name' => 'Galon', 'symbol' => 'glns'], 'name', ['name' => 'Galon Besar', 'symbol' => 'glnb']],
            'gudang' => ['warehouses', Warehouse::class, ['name' => 'Gudang Timur', 'code' => 'WH-TMR', 'address' => 'Jl. Timur 1', 'pic' => 'Andi', 'phone' => '0812'], 'code', ['name' => 'Gudang Timur 2', 'code' => 'WH-TMR2', 'pic' => 'Budi']],
        ];
    }

    private function admin()
    {
        return $this->userWithRole('superadmin');
    }

    #[DataProvider('entities')]
    public function test_create_show_update_delete(string $path, string $model, array $payload, string $unique, array $change): void
    {
        $admin = $this->admin();

        $id = $this->actingAs($admin)->postJson("/api/$path", $payload)
            ->assertCreated()->assertJsonPath('success', true)->json('data.id');

        $this->actingAs($admin)->getJson("/api/$path/$id")
            ->assertOk()->assertJsonPath("data.$unique", $payload[$unique]);

        $this->actingAs($admin)->putJson("/api/$path/$id", array_merge($payload, $change))
            ->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas((new $model)->getTable(), ['id' => $id] + $change);

        $this->actingAs($admin)->deleteJson("/api/$path/$id")->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseMissing((new $model)->getTable(), ['id' => $id]);
    }

    #[DataProvider('entities')]
    public function test_unique_field_is_enforced_on_create(string $path, string $model, array $payload, string $unique): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->postJson("/api/$path", $payload)->assertCreated();

        $this->actingAs($admin)->postJson("/api/$path", $payload)
            ->assertStatus(422)->assertJsonValidationErrors($unique);
    }

    #[DataProvider('entities')]
    public function test_saving_a_record_without_changing_its_unique_field_is_allowed(string $path, string $model, array $payload): void
    {
        $admin = $this->admin();
        $id = $this->actingAs($admin)->postJson("/api/$path", $payload)->json('data.id');

        // Sebelumnya gagal: aturan unique memakai parameter rute yang salah.
        $this->actingAs($admin)->putJson("/api/$path/$id", $payload)->assertOk();
    }

    #[DataProvider('entities')]
    public function test_update_cannot_take_another_records_unique_value(string $path, string $model, array $payload, string $unique, array $change): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->postJson("/api/$path", $payload)->assertCreated();
        $other = $this->actingAs($admin)->postJson("/api/$path", array_merge($payload, $change))->assertCreated()->json('data.id');

        $this->actingAs($admin)->putJson("/api/$path/$other", $payload)
            ->assertStatus(422)->assertJsonValidationErrors($unique);
    }

    #[DataProvider('entities')]
    public function test_required_fields_and_not_found(string $path): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson("/api/$path", [])->assertStatus(422);
        $this->actingAs($admin)->getJson("/api/$path/9999")->assertNotFound();
        $this->actingAs($admin)->deleteJson("/api/$path/9999")->assertNotFound();
    }

    public function test_search_and_pagination(): void
    {
        $admin = $this->admin();
        foreach (['Air Mineral', 'Air Soda', 'Jus Jeruk'] as $name) {
            Category::factory()->create(['name' => $name, 'description' => null]);
        }

        $this->actingAs($admin)->getJson('/api/categories?search=Air')
            ->assertOk()->assertJsonPath('meta.total', 2);

        $this->actingAs($admin)->getJson('/api/categories?per_page=2&page=2')
            ->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin)->getJson('/api/categories?per_page=5000')
            ->assertOk()->assertJsonPath('meta.per_page', 100);

        Warehouse::factory()->create(['name' => 'Gudang Utara', 'code' => 'UTR', 'pic' => 'Citra']);
        Warehouse::factory()->create(['name' => 'Gudang Selatan', 'code' => 'SLT', 'pic' => 'Dewi']);
        $this->actingAs($admin)->getJson('/api/warehouses?search=Citra')->assertOk()->assertJsonPath('meta.total', 1);

        Unit::factory()->create(['name' => 'Kardus', 'symbol' => 'krd']);
        $this->actingAs($admin)->getJson('/api/units?search=krd')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_search_does_not_leak_through_or_conditions(): void
    {
        // Kondisi OR di pencarian harus dikelompokkan; ini memastikan hasil tetap benar
        // walau query dasar memiliki filter lain (withCount) yang ikut dijalankan.
        $admin = $this->admin();
        Brand::factory()->create(['name' => 'Aqua', 'description' => 'air mineral']);
        Brand::factory()->create(['name' => 'Teh', 'description' => 'minuman teh']);

        $this->actingAs($admin)->getJson('/api/brands?search=mineral')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Aqua');
    }

    public function test_category_and_brand_lists_include_product_counts(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        Product::factory()->count(3)->create(['category_id' => $category->id, 'brand_id' => $brand->id]);

        $this->actingAs($admin)->getJson('/api/categories')->assertJsonPath('data.0.products_count', 3);
        $this->actingAs($admin)->getJson('/api/brands')->assertJsonPath('data.0.products_count', 3);
    }

    public function test_cannot_delete_category_used_by_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(2)->create(['category_id' => $category->id]);

        $this->actingAs($this->admin())->deleteJson("/api/categories/{$category->id}")
            ->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Kategori tidak dapat dihapus karena masih dipakai oleh 2 produk.']);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertSame(2, Product::count(), 'produk tidak boleh ikut terhapus');
    }

    public function test_cannot_delete_brand_used_by_products(): void
    {
        $brand = Brand::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id]);

        $this->actingAs($this->admin())->deleteJson("/api/brands/{$brand->id}")
            ->assertStatus(422)->assertJsonPath('message', 'Brand tidak dapat dihapus karena masih dipakai oleh 1 produk.');

        $this->assertDatabaseHas('brands', ['id' => $brand->id]);
    }

    public function test_cannot_delete_unit_used_by_products_by_name_or_symbol(): void
    {
        $unit = Unit::factory()->create(['name' => 'Botol', 'symbol' => 'btl']);
        Product::factory()->create(['unit' => 'botol']);   // beda huruf besar kecil dengan nama
        Product::factory()->create(['unit' => 'BTL']);     // singkatan

        $this->actingAs($this->admin())->deleteJson("/api/units/{$unit->id}")
            ->assertStatus(422)->assertJsonPath('message', 'Satuan tidak dapat dihapus karena masih dipakai oleh 2 produk.');

        $this->assertDatabaseHas('units', ['id' => $unit->id]);
    }

    public function test_renaming_a_unit_updates_products_that_use_it(): void
    {
        $unit = Unit::factory()->create(['name' => 'Botol', 'symbol' => 'btl']);
        $product = Product::factory()->create(['unit' => 'Botol']);
        $other = Product::factory()->create(['unit' => 'dus']);

        $this->actingAs($this->admin())->putJson("/api/units/{$unit->id}", ['name' => 'Botol Kaca', 'symbol' => 'btl'])->assertOk();

        $this->assertSame('Botol Kaca', $product->fresh()->unit);
        $this->assertSame('dus', $other->fresh()->unit);
    }

    public function test_cannot_delete_warehouse_with_stock(): void
    {
        $stock = ProductStock::factory()->create(['quantity' => 5]);

        $this->actingAs($this->admin())->deleteJson("/api/warehouses/{$stock->warehouse_id}")
            ->assertStatus(422)->assertJson(['success' => false]);

        $this->assertDatabaseHas('warehouses', ['id' => $stock->warehouse_id]);
        $this->assertDatabaseHas('product_stocks', ['id' => $stock->id]);
    }

    public function test_cannot_delete_warehouse_with_stock_history_even_if_stock_is_zero(): void
    {
        $stock = ProductStock::factory()->create(['quantity' => 0]);
        StockMutation::create([
            'product_id' => $stock->product_id, 'warehouse_id' => $stock->warehouse_id,
            'quantity' => 0, 'reference_type' => 'adjustment',
        ]);

        $this->actingAs($this->admin())->deleteJson("/api/warehouses/{$stock->warehouse_id}")->assertStatus(422);
        $this->assertDatabaseCount('stock_mutations', 1);
    }

    public function test_unused_records_can_be_deleted(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create();
        $warehouse = Warehouse::factory()->create();
        ProductStock::factory()->create(['quantity' => 0, 'warehouse_id' => $warehouse->id]);

        $this->actingAs($admin)->deleteJson("/api/categories/{$category->id}")->assertOk();
        $this->actingAs($admin)->deleteJson("/api/warehouses/{$warehouse->id}")->assertOk();
    }

    public function test_warehouse_code_is_unique_and_pic_is_saved(): void
    {
        $admin = $this->admin();
        Warehouse::factory()->create(['code' => 'WH-X']);

        $this->actingAs($admin)->postJson('/api/warehouses', ['name' => 'Baru', 'code' => 'WH-X'])
            ->assertStatus(422)->assertJsonValidationErrors('code');

        $this->actingAs($admin)->postJson('/api/warehouses', ['name' => 'Baru', 'code' => 'WH-Y', 'pic' => 'Rina'])
            ->assertCreated()->assertJsonPath('data.pic', 'Rina');
    }

    public function test_non_superadmin_cannot_write_master_data(): void
    {
        $adminToko = $this->userWithRole('admin-toko');
        $category = Category::factory()->create();

        $this->actingAs($adminToko)->postJson('/api/categories', ['name' => 'X'])->assertForbidden();
        $this->actingAs($adminToko)->putJson("/api/categories/{$category->id}", ['name' => 'Y'])->assertForbidden();
        $this->actingAs($adminToko)->deleteJson("/api/categories/{$category->id}")->assertForbidden();
        $this->actingAs($adminToko)->getJson('/api/categories')->assertOk();
    }

    public static function masterPages(): array
    {
        return [
            'kategori' => ['/master/kategori', 'category', 'category-table-body'],
            'brand' => ['/master/brand', 'brand', 'brand-table-body'],
            'satuan' => ['/master/satuan', 'unit', 'unit-table-body'],
            'gudang' => ['/inventori/gudang', 'warehouse', 'warehouse-grid'],
        ];
    }

    #[DataProvider('masterPages')]
    public function test_master_pages_have_list_container_search_and_shared_modal(string $url, string $master, string $container): void
    {
        $html = $this->actingAs($this->admin())->get($url)->assertOk()->getContent();

        $this->assertStringContainsString('data-master="'.$master.'"', $html);
        $this->assertStringContainsString('id="'.$container.'"', $html);
        $this->assertStringContainsString('id="master-search"', $html);
        $this->assertStringContainsString('id="master-pagination"', $html);
        // Formulir tambah/ubah dibuat dinamis oleh Dialog.form (resources/js/dialog.js), bukan markup statis.
        $this->assertStringContainsString('onclick="masterOpenCreate()"', $html);
    }
}
