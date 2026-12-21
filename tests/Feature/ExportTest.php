<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Repositories\ExportRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Tests\Concerns\BuildsPurchases;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use BuildsPurchases;

    private function admin(): User
    {
        return $this->userWithRole('superadmin');
    }

    /** Unduh dan urai CSV: [raw, rows]. Baris pertama adalah judul kolom. */
    private function download(string $query, ?User $user = null): array
    {
        $response = $this->actingAs($user ?? $this->admin())->get('/api/exports/'.$query);
        $response->assertOk();
        $raw = $response->streamedContent();

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, substr($raw, 3));
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $rows[] = $row;
        }

        return [$raw, $rows, $response];
    }

    public function test_products_export_has_bom_headers_filename_and_one_row_per_product(): void
    {
        Product::factory()->count(3)->create();

        [$raw, $rows, $response] = $this->download('products');

        $this->assertSame("\xEF\xBB\xBF", substr($raw, 0, 3), 'BOM UTF-8 harus ada');
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression('/attachment; filename=produk-\d{8}-\d{6}\.csv/', $response->headers->get('Content-Disposition'));
        $this->assertSame(['SKU', 'Barcode', 'Nama Produk', 'Kategori', 'Brand', 'Satuan', 'Volume', 'Harga Beli', 'Harga Eceran', 'Harga Grosir', 'Harga Agen', 'Stok Minimum', 'Total Stok', 'Status'], $rows[0]);
        $this->assertCount(4, $rows, '1 judul + 3 produk');
        $this->assertCount(14, $rows[1]);
    }

    public function test_indonesian_characters_commas_quotes_and_money_survive_a_round_trip(): void
    {
        $category = Category::factory()->create(['name' => 'Minuman, Segar']);
        Product::factory()->create([
            'name' => 'Café Latté "Jumbo" Pak Budi, 600ml',
            'category_id' => $category->id,
            'purchase_price' => '1234567.50', 'retail_price' => '99.99', 'wholesale_price' => '0.10',
        ]);

        [$raw, $rows] = $this->download('products');

        $this->assertStringContainsString('Café Latté', $raw);
        $this->assertSame('Café Latté "Jumbo" Pak Budi, 600ml', $rows[1][2]);
        $this->assertSame('Minuman, Segar', $rows[1][3]);
        $this->assertSame(['1234567.50', '99.99', '0.10'], [$rows[1][7], $rows[1][8], $rows[1][9]]);
    }

    public function test_spreadsheet_formulas_in_text_are_neutralised_but_numbers_are_not(): void
    {
        Product::factory()->create(['name' => '=HYPERLINK("http://x","klik")', 'barcode' => '+62812']);
        $purchase = $this->makePurchase([['qty' => 10, 'cost_price' => '1000']]);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$purchase->id}/payments", ['amount' => '10000', 'method' => 'transfer'])->assertCreated();
        $this->actingAs($this->admin())->postJson('/api/purchase-returns', ['purchase_id' => $purchase->id, 'items' => [['product_id' => $purchase->items()->first()->product_id, 'qty' => 4]]])->assertCreated();

        [, $products] = $this->download('products');
        $formula = collect($products)->first(fn ($r) => str_contains($r[2], 'HYPERLINK'));
        $this->assertSame('\'=HYPERLINK("http://x","klik")', $formula[2]);
        $this->assertSame("'+62812", $formula[1]);

        [, $purchases] = $this->download('purchases');
        $this->assertSame('-4000.00', $purchases[1][12], 'kelebihan bayar tetap angka negatif, bukan teks');
    }

    public function test_stock_export_filters_by_warehouse_and_category_and_labels_status(): void
    {
        $w1 = Warehouse::factory()->create(['name' => 'Gudang Utama']);
        $w2 = Warehouse::factory()->create(['name' => 'Gudang Cabang']);
        $cat = Category::factory()->create();
        $a = Product::factory()->create(['minimum_stock' => 10, 'category_id' => $cat->id]);
        $b = Product::factory()->create(['minimum_stock' => 10]);
        $c = Product::factory()->create(['minimum_stock' => 10]);
        ProductStock::create(['product_id' => $a->id, 'warehouse_id' => $w1->id, 'quantity' => 50]);
        ProductStock::create(['product_id' => $b->id, 'warehouse_id' => $w1->id, 'quantity' => 5]);
        ProductStock::create(['product_id' => $c->id, 'warehouse_id' => $w1->id, 'quantity' => 0]);
        ProductStock::create(['product_id' => $a->id, 'warehouse_id' => $w2->id, 'quantity' => 7]);

        [, $all] = $this->download('stocks');
        $this->assertCount(5, $all);
        $this->assertSame(['Kode Gudang', 'Gudang', 'SKU', 'Nama Produk', 'Kategori', 'Satuan', 'Qty', 'Stok Minimum', 'Status Stok'], $all[0]);

        [, $one] = $this->download("stocks?warehouse_id={$w1->id}");
        $this->assertCount(4, $one);
        $this->assertSame(['Aman', 'Menipis', 'Habis'], collect($one)->slice(1)->map(fn ($r) => $r[8])->sortBy(fn ($s) => array_search($s, ['Aman', 'Menipis', 'Habis']))->values()->all());

        [, $byCat] = $this->download("stocks?category_id={$cat->id}");
        $this->assertCount(3, $byCat, 'produk $a di dua gudang');
    }

    public function test_purchases_export_columns_filters_and_validation(): void
    {
        $s1 = Supplier::factory()->create(['name' => 'PT Air Murni']);
        $s2 = Supplier::factory()->create(['name' => 'CV Galon Jaya']);
        $this->makePurchase([['qty' => 3, 'cost_price' => '33.33']], overrides: ['supplier' => $s1, 'purchase_date' => '2026-11-10', 'due_date' => '2026-11-20']);
        $paid = $this->makePurchase([['qty' => 1, 'cost_price' => '500']], overrides: ['supplier' => $s2, 'purchase_date' => '2026-12-05']);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$paid->id}/payments", ['amount' => '200', 'method' => 'tunai'])->assertCreated();
        $this->makePurchase([['qty' => 1, 'cost_price' => '10']], receive: false, overrides: ['supplier' => $s2, 'purchase_date' => '2026-12-06']);

        [, $rows] = $this->download('purchases');
        $this->assertCount(4, $rows);
        $this->assertSame(['No. Faktur', 'Tanggal Pembelian', 'Jatuh Tempo', 'Kode Supplier', 'Supplier', 'Gudang', 'Subtotal', 'Diskon', 'Pajak', 'Total', 'Dibayar', 'Retur', 'Sisa Hutang', 'Status', 'Status Pembayaran'], $rows[0]);

        $first = $rows[1];
        $this->assertSame(['2026-11-10', '2026-11-20', 'PT Air Murni', '99.99', '0.00', '0.00', '99.99', 'Diterima', 'Belum dibayar'], [$first[1], $first[2], $first[4], $first[6], $first[10], $first[11], $first[12], $first[13], $first[14]]);
        $second = $rows[2];
        $this->assertSame(['500.00', '200.00', '300.00', 'Dicicil'], [$second[9], $second[10], $second[12], $second[14]]);
        $pending = $rows[3];
        $this->assertSame(['Menunggu', '0.00'], [$pending[13], $pending[12]], 'pending belum menimbulkan hutang');

        [, $byDate] = $this->download('purchases?date_from=2026-12-01&date_to=2026-12-31');
        $this->assertCount(3, $byDate);
        [, $bySupplier] = $this->download("purchases?supplier_id={$s1->id}");
        $this->assertCount(2, $bySupplier);
        [, $byStatus] = $this->download('purchases?status=pending');
        $this->assertCount(2, $byStatus);

        $this->actingAs($this->admin())->getJson('/api/exports/purchases?status=overdue')->assertStatus(422)->assertJsonValidationErrors('status');
        $this->actingAs($this->admin())->getJson('/api/exports/purchases?date_from=2026-12-10&date_to=2026-12-01')->assertStatus(422)->assertJsonValidationErrors('date_to');
    }

    public function test_payables_export_has_only_open_debt_and_late_days(): void
    {
        Carbon::setTestNow('2026-12-21 09:00:00');
        $late = $this->makePurchase([['qty' => 1, 'cost_price' => '1000']], overrides: ['due_date' => '2026-12-11']);
        $this->makePurchase([['qty' => 1, 'cost_price' => '2000']], overrides: ['due_date' => '2027-01-15']);
        $done = $this->makePurchase([['qty' => 1, 'cost_price' => '300']]);
        $this->actingAs($this->admin())->postJson("/api/purchases/{$done->id}/payments", ['amount' => '300', 'method' => 'tunai'])->assertCreated();
        $this->makePurchase(receive: false);

        [, $rows] = $this->download('payables');
        $this->assertCount(3, $rows, 'hanya 2 pembelian terbuka');
        $this->assertSame('Terlambat (hari)', $rows[0][15]);
        $this->assertSame([$late->invoice_number, '10', 'Belum dibayar'], [$rows[1][0], $rows[1][15], $rows[1][14]], 'jatuh tempo terdekat dulu, terlambat 10 hari');
        $this->assertSame('0', $rows[2][15]);

        [, $overdue] = $this->download('payables?status=overdue');
        $this->assertCount(2, $overdue);

        Carbon::setTestNow();
    }

    public function test_purchase_returns_export_has_one_row_per_item(): void
    {
        $a = Product::factory()->create(['sku' => 'SKU-A']);
        $b = Product::factory()->create(['sku' => 'SKU-B']);
        $s = Supplier::factory()->create(['name' => 'PT Air Murni']);
        $purchase = $this->makePurchase([['qty' => 5, 'cost_price' => '100', 'product' => $a], ['qty' => 5, 'cost_price' => '200', 'product' => $b]], overrides: ['supplier' => $s]);
        $this->actingAs($this->admin())->postJson('/api/purchase-returns', [
            'purchase_id' => $purchase->id, 'notes' => '=cmd|calc',
            'items' => [['product_id' => $a->id, 'qty' => 2], ['product_id' => $b->id, 'qty' => 1]],
        ])->assertCreated();

        [, $rows] = $this->download('purchase-returns');

        $this->assertSame(['No. Retur', 'Tanggal Retur', 'No. Faktur', 'Supplier', 'SKU', 'Nama Produk', 'Qty', 'Nilai Retur', 'Keterangan', 'Dicatat Oleh'], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame(['SKU-A', '2', '200.00'], [$rows[1][4], $rows[1][6], $rows[1][7]]);
        $this->assertSame(['SKU-B', '1', '200.00'], [$rows[2][4], $rows[2][6], $rows[2][7]]);
        $this->assertSame("'=cmd|calc", $rows[1][8]);

        [, $none] = $this->download("purchase-returns?supplier_id=".Supplier::factory()->create()->id);
        $this->assertCount(1, $none, 'hanya judul kolom bila tidak ada data');
    }

    public function test_row_count_matches_with_many_rows_and_query_count_does_not_grow(): void
    {
        $admin = $this->admin();
        Product::factory()->count(60)->create();
        $this->download('products', $admin); // pemanasan: cache permission terisi

        DB::flushQueryLog();
        DB::enableQueryLog();
        [, $rows] = $this->download('products', $admin);
        $small = count(DB::getQueryLog());

        Product::factory()->count(140)->create();
        DB::flushQueryLog();
        [, $more] = $this->download('products', $admin);
        $large = count(DB::getQueryLog());

        $this->assertCount(61, $rows);
        $this->assertCount(201, $more);
        $this->assertSame($small, $large, 'jumlah query tetap walau baris bertambah (tanpa N+1)');
    }

    public function test_sources_are_lazy_cursors_not_loaded_collections(): void
    {
        $repo = app(ExportRepositoryInterface::class);

        foreach (['products', 'stocks', 'purchases', 'payables', 'purchaseReturns'] as $method) {
            $this->assertInstanceOf(LazyCollection::class, $repo->{$method}([]), $method);
        }
    }

    public function test_permissions(): void
    {
        $this->getJson('/api/exports/products')->assertUnauthorized();

        foreach (['kasir', 'gudang'] as $role) {
            foreach (['products', 'stocks', 'purchases', 'payables', 'purchase-returns'] as $dataset) {
                $this->actingAs($this->userWithRole($role))->get("/api/exports/{$dataset}")->assertForbidden();
            }
        }

        $adminToko = $this->userWithRole('admin-toko');
        foreach (['products', 'stocks', 'purchases', 'payables', 'purchase-returns'] as $dataset) {
            $this->actingAs($adminToko)->get("/api/exports/{$dataset}")->assertOk();
        }

        $this->actingAs($this->admin())->get('/api/exports/penjualan')->assertNotFound();
    }
}
