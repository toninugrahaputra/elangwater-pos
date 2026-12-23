<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\StockMutationController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\PayableController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\WholesaleController;
use App\Http\Controllers\DeliveryController;

/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
| Pembatasan akses memakai permission (middleware `permission:`), bukan role,
| supaya bisa diatur per aksi. Pemetaan default role ada di
| database/seeders/PermissionSeeder.php dan docs/PERMISSIONS.md.
| Middleware `active` menolak user yang dinonaktifkan.
*/

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [UserController::class, 'me']);
    // Ganti kata sandi sendiri: semua akun aktif, tanpa permission khusus. Tebakan salah untuk kata
    // sandi saat ini dibatasi 5 per menit per user di UserService::changePassword().
    Route::put('user/password', [PasswordController::class, 'update']);

    // Manajemen user (default: hanya superadmin)
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.index');
    Route::post('users', [UserController::class, 'store'])->middleware('permission:users.create');
    Route::get('users/{id}', [UserController::class, 'show'])->middleware('permission:users.index');
    Route::put('users/{id}', [UserController::class, 'update'])->middleware('permission:users.edit');
    Route::patch('users/{id}', [UserController::class, 'update'])->middleware('permission:users.edit');
    Route::put('users/{id}/role', [UserController::class, 'updateRole'])->middleware('permission:users.edit');
    Route::post('users/{id}/deactivate', [UserController::class, 'deactivate'])->middleware('permission:users.deactivate');
    Route::post('users/{id}/activate', [UserController::class, 'activate'])->middleware('permission:users.deactivate');

    // Produk: rute khusus harus sebelum products/{id}
    Route::get('products/sku/{sku}', [ProductController::class, 'getBySku'])->middleware('permission:products.index');
    Route::get('products/barcode/{barcode}', [ProductController::class, 'getByBarcode'])->middleware('permission:products.index');
    Route::get('products/{productId}/stock/{warehouseId}', [ProductController::class, 'getStock'])->middleware('permission:products.view-stock');
    Route::post('products/{productId}/stock/{warehouseId}', [ProductController::class, 'updateStock'])->middleware('permission:product-stocks.edit');

    // Aturan harga grosir; izinnya sama dengan mengubah harga produk.
    Route::put('pricing/wholesale', [WholesaleController::class, 'update'])->middleware('permission:products.edit');
    // products
    Route::get('products', [ProductController::class, 'index'])->middleware('permission:products.index');
    Route::get('products/{id}', [ProductController::class, 'show'])->middleware('permission:products.index');
    Route::post('products', [ProductController::class, 'store'])->middleware('permission:products.create');
    Route::put('products/{id}', [ProductController::class, 'update'])->middleware('permission:products.edit');
    Route::patch('products/{id}', [ProductController::class, 'update'])->middleware('permission:products.edit');
    Route::delete('products/{id}', [ProductController::class, 'destroy'])->middleware('permission:products.delete');
    Route::post('products/{id}/image', [ProductController::class, 'uploadImage'])->whereNumber('id')->middleware('permission:products.edit');
    Route::delete('products/{id}/image', [ProductController::class, 'deleteImage'])->whereNumber('id')->middleware('permission:products.edit');

    // categories
    Route::get('categories', [CategoryController::class, 'index'])->middleware('permission:categories.index');
    Route::get('categories/{id}', [CategoryController::class, 'show'])->middleware('permission:categories.index');
    Route::post('categories', [CategoryController::class, 'store'])->middleware('permission:categories.create');
    Route::put('categories/{id}', [CategoryController::class, 'update'])->middleware('permission:categories.edit');
    Route::patch('categories/{id}', [CategoryController::class, 'update'])->middleware('permission:categories.edit');
    Route::delete('categories/{id}', [CategoryController::class, 'destroy'])->middleware('permission:categories.delete');

    // brands
    Route::get('brands', [BrandController::class, 'index'])->middleware('permission:brands.index');
    Route::get('brands/{id}', [BrandController::class, 'show'])->middleware('permission:brands.index');
    Route::post('brands', [BrandController::class, 'store'])->middleware('permission:brands.create');
    Route::put('brands/{id}', [BrandController::class, 'update'])->middleware('permission:brands.edit');
    Route::patch('brands/{id}', [BrandController::class, 'update'])->middleware('permission:brands.edit');
    Route::delete('brands/{id}', [BrandController::class, 'destroy'])->middleware('permission:brands.delete');

    // units
    Route::get('units', [UnitController::class, 'index'])->middleware('permission:units.index');
    Route::get('units/{id}', [UnitController::class, 'show'])->middleware('permission:units.index');
    Route::post('units', [UnitController::class, 'store'])->middleware('permission:units.create');
    Route::put('units/{id}', [UnitController::class, 'update'])->middleware('permission:units.edit');
    Route::patch('units/{id}', [UnitController::class, 'update'])->middleware('permission:units.edit');
    Route::delete('units/{id}', [UnitController::class, 'destroy'])->middleware('permission:units.delete');

    // warehouses
    Route::get('warehouses', [WarehouseController::class, 'index'])->middleware('permission:warehouses.index');
    Route::get('warehouses/{id}', [WarehouseController::class, 'show'])->middleware('permission:warehouses.index');
    Route::post('warehouses', [WarehouseController::class, 'store'])->middleware('permission:warehouses.create');
    Route::put('warehouses/{id}', [WarehouseController::class, 'update'])->middleware('permission:warehouses.edit');
    Route::patch('warehouses/{id}', [WarehouseController::class, 'update'])->middleware('permission:warehouses.edit');
    Route::delete('warehouses/{id}', [WarehouseController::class, 'destroy'])->middleware('permission:warehouses.delete');

    // product-stocks
    Route::get('product-stocks', [ProductStockController::class, 'index'])->middleware('permission:product-stocks.index');
    Route::get('product-stocks/{id}', [ProductStockController::class, 'show'])->middleware('permission:product-stocks.index');
    Route::post('product-stocks', [ProductStockController::class, 'store'])->middleware('permission:product-stocks.create');
    Route::put('product-stocks/{id}', [ProductStockController::class, 'update'])->middleware('permission:product-stocks.edit');
    Route::patch('product-stocks/{id}', [ProductStockController::class, 'update'])->middleware('permission:product-stocks.edit');
    Route::delete('product-stocks/{id}', [ProductStockController::class, 'destroy'])->middleware('permission:product-stocks.delete');

    // customers
    Route::get('customers', [CustomerController::class, 'index'])->middleware('permission:customers.index');
    Route::get('customers/report', [CustomerController::class, 'report'])->middleware('permission:sales.index');
    Route::get('customers/{id}/sales', [CustomerController::class, 'history'])->whereNumber('id')->middleware('permission:sales.index');
    Route::get('customers/{id}', [CustomerController::class, 'show'])->whereNumber('id')->middleware('permission:customers.index');
    Route::post('customers', [CustomerController::class, 'store'])->middleware('permission:customers.create');
    Route::put('customers/{id}', [CustomerController::class, 'update'])->whereNumber('id')->middleware('permission:customers.edit');
    Route::patch('customers/{id}', [CustomerController::class, 'update'])->whereNumber('id')->middleware('permission:customers.edit');
    Route::delete('customers/{id}', [CustomerController::class, 'destroy'])->whereNumber('id')->middleware('permission:customers.delete');

    // suppliers
    Route::get('suppliers', [SupplierController::class, 'index'])->middleware('permission:suppliers.index');
    Route::get('suppliers/{id}', [SupplierController::class, 'show'])->middleware('permission:suppliers.index');
    Route::post('suppliers', [SupplierController::class, 'store'])->middleware('permission:suppliers.create');
    Route::put('suppliers/{id}', [SupplierController::class, 'update'])->middleware('permission:suppliers.edit');
    Route::patch('suppliers/{id}', [SupplierController::class, 'update'])->middleware('permission:suppliers.edit');
    Route::delete('suppliers/{id}', [SupplierController::class, 'destroy'])->middleware('permission:suppliers.delete');

    // stock-mutations
    Route::get('stock-mutations', [StockMutationController::class, 'index'])->middleware('permission:stock-mutations.index');
    Route::get('stock-mutations/{id}', [StockMutationController::class, 'show'])->middleware('permission:stock-mutations.index');
    // Tanpa POST: mutasi hanya dibuat StockService bersama perubahan stoknya, supaya kartu stok selalu cocok.
    Route::put('stock-mutations/{id}', [StockMutationController::class, 'update'])->middleware('permission:stock-mutations.edit');
    Route::patch('stock-mutations/{id}', [StockMutationController::class, 'update'])->middleware('permission:stock-mutations.edit');
    Route::delete('stock-mutations/{id}', [StockMutationController::class, 'destroy'])->middleware('permission:stock-mutations.delete');

    // purchases
    Route::get('purchases', [PurchaseController::class, 'index'])->middleware('permission:purchases.index');
    Route::get('purchases/{id}', [PurchaseController::class, 'show'])->middleware('permission:purchases.index');
    Route::post('purchases', [PurchaseController::class, 'store'])->middleware('permission:purchases.create');
    Route::put('purchases/{id}', [PurchaseController::class, 'update'])->middleware('permission:purchases.edit');
    Route::patch('purchases/{id}', [PurchaseController::class, 'update'])->middleware('permission:purchases.edit');
    Route::delete('purchases/{id}', [PurchaseController::class, 'destroy'])->middleware('permission:purchases.delete');

    // Aksi pembelian di luar CRUD: status hanya berubah lewat endpoint ini.
    Route::post('purchases/{id}/receive', [PurchaseController::class, 'receive'])->middleware('permission:purchases.receive');
    Route::post('purchases/{id}/cancel', [PurchaseController::class, 'cancel'])->middleware('permission:purchases.edit');

    // Hutang ke supplier. Pembayaran sengaja tanpa rute PUT atau DELETE: tidak boleh diubah atau dihapus.
    Route::get('payables/summary', [PayableController::class, 'summary'])->middleware('permission:payables.index');
    Route::get('payables', [PayableController::class, 'index'])->middleware('permission:payables.index');
    Route::get('purchases/{id}/payments', [PayableController::class, 'payments'])->middleware('permission:payables.index');
    Route::post('purchases/{id}/payments', [PayableController::class, 'pay'])->middleware('permission:payables.pay');

    // Retur pembelian: hanya baca dan buat. Tanpa PUT atau DELETE; koreksi dengan retur baru.
    Route::get('purchase-returns', [PurchaseReturnController::class, 'index'])->middleware('permission:purchase-returns.index');
    Route::get('purchase-returns/{id}', [PurchaseReturnController::class, 'show'])->middleware('permission:purchase-returns.index');
    Route::post('purchase-returns', [PurchaseReturnController::class, 'store'])->middleware('permission:purchase-returns.create');
    Route::get('purchases/{id}/returnable', [PurchaseReturnController::class, 'returnable'])->middleware('permission:purchase-returns.create');

    // Ringkasan dashboard; isinya disaring per permission di DashboardService.
    Route::get('dashboard', DashboardController::class)->middleware('permission:reports.view');

    // Penjualan kasir. Tanpa PUT atau DELETE: koreksi lewat pembatalan yang mengembalikan stok.
    Route::get('sales/summary', [SaleController::class, 'summary'])->middleware('permission:sales.index');
    Route::get('sales/report', [SaleController::class, 'report'])->middleware('permission:sales.index');
    Route::get('sales', [SaleController::class, 'index'])->middleware('permission:sales.index');
    Route::get('sales/{id}', [SaleController::class, 'show'])->whereNumber('id')->middleware('permission:sales.index');
    Route::post('sales', [SaleController::class, 'store'])->middleware('permission:pos.checkout');
    Route::post('sales/{id}/cancel', [SaleController::class, 'cancel'])->whereNumber('id')->middleware('permission:sales.delete');

    // Stock opname. Stok hanya berubah lewat approve.
    Route::prefix('stock-opnames')->middleware('permission:stock-mutations.create')->group(function () {
        Route::get('/', [StockOpnameController::class, 'index']);
        Route::post('/', [StockOpnameController::class, 'store']);
        Route::get('{id}', [StockOpnameController::class, 'show'])->whereNumber('id');
        Route::put('{id}/items/{itemId}/count', [StockOpnameController::class, 'count'])->whereNumber(['id', 'itemId']);
        Route::put('{id}/items/{itemId}/reason', [StockOpnameController::class, 'explain'])->whereNumber(['id', 'itemId']);
        Route::post('{id}/submit', [StockOpnameController::class, 'submit'])->whereNumber('id');
        Route::post('{id}/cancel', [StockOpnameController::class, 'cancel'])->whereNumber('id');
        Route::middleware('permission:stock-mutations.approve')->group(function () {
            Route::post('{id}/send-back', [StockOpnameController::class, 'sendBack'])->whereNumber('id');
            Route::post('{id}/approve', [StockOpnameController::class, 'approve'])->whereNumber('id');
        });
    });

    // Transfer gudang. Stok asal berkurang saat dikirim, stok tujuan bertambah saat diterima.
    Route::prefix('stock-transfers')->group(function () {
        Route::get('/', [StockTransferController::class, 'index'])->middleware('permission:transfers.index');
        Route::get('{id}', [StockTransferController::class, 'show'])->whereNumber('id')->middleware('permission:transfers.index');
        Route::post('/', [StockTransferController::class, 'store'])->middleware('permission:transfers.create');
        Route::middleware('permission:transfers.approve')->group(function () {
            Route::post('{id}/receive', [StockTransferController::class, 'receive'])->whereNumber('id');
            Route::post('{id}/cancel', [StockTransferController::class, 'cancel'])->whereNumber('id');
        });
    });

    // Delivery Order. Status hanya berubah lewat aksi di bawah; tidak ada rute DELETE.
    Route::post('sales/{saleId}/delivery', [DeliveryController::class, 'store'])->whereNumber('saleId')->middleware('permission:sales.create');
    Route::prefix('deliveries')->group(function () {
        Route::middleware('permission:sales.index')->group(function () {
            Route::get('/', [DeliveryController::class, 'index']);
            Route::get('{id}', [DeliveryController::class, 'show'])->whereNumber('id');
            Route::get('{id}/proof', [DeliveryController::class, 'proof'])->whereNumber('id');
        });
        Route::middleware('permission:sales.create')->group(function () {
            Route::put('{id}', [DeliveryController::class, 'update'])->whereNumber('id');
            Route::post('{id}/ship', [DeliveryController::class, 'ship'])->whereNumber('id');
            Route::post('{id}/deliver', [DeliveryController::class, 'deliver'])->whereNumber('id');
            Route::post('{id}/fail', [DeliveryController::class, 'fail'])->whereNumber('id');
            Route::post('{id}/reschedule', [DeliveryController::class, 'reschedule'])->whereNumber('id');
            Route::post('{id}/proof', [DeliveryController::class, 'uploadProof'])->whereNumber('id');
        });
    });

    // Ekspor CSV (stream). Permission khusus reports.export, bukan sekadar login.
    Route::get('exports/{dataset}', ExportController::class)
        ->where('dataset', 'products|stocks|purchases|payables|purchase-returns|sales')
        ->middleware('permission:reports.export');

    // cash-transactions
    Route::get('cash-transactions', [CashTransactionController::class, 'index'])->middleware('permission:cash-transactions.index');
    Route::get('cash-transactions/report', [CashTransactionController::class, 'report'])->middleware('permission:cash-transactions.index');
    Route::post('cash-transactions', [CashTransactionController::class, 'store'])->middleware('permission:cash-transactions.create');
    Route::post('cash-transactions/{id}/cancel', [CashTransactionController::class, 'cancel'])->whereNumber('id')->middleware('permission:cash-transactions.delete');
});
