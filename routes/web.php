<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Authentication Routes (Guest only)
Route::middleware(['guest'])->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Protected Routes (Authenticated only)
// auth.session: sesi yang kata sandinya sudah diganti di perangkat lain otomatis dikeluarkan.
Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    // Logout harus di grup auth: middleware guest mengalihkan user yang sedang login.
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Setiap halaman dijaga permission di server. Atribut data-permission di
    // Blade hanya mengatur tampilan dan bukan pengaman.
    $page = function (string $uri, string $view, string $permission, string $name) {
        return Route::get($uri, function () use ($view) {
            $user = auth()->user();
            $user->load(['roles', 'permissions']);

            return view($view, ['user' => $user]);
        })->middleware('permission:'.$permission)->name($name);
    };

    // Halaman akun: untuk semua user yang login, tanpa permission khusus.
    Route::get('/akun/password', function () {
        $user = auth()->user();
        $user->load(['roles', 'permissions']);

        return view('pages.akun.password', ['user' => $user]);
    })->name('akun.password');

    $page('/', 'pages.dashboard', 'reports.view', 'dashboard');

    // Master Data
    Route::prefix('master')->name('master.')->group(function () use ($page) {
        $page('/produk', 'pages.master.produk', 'master-data.view', 'produk');
        $page('/produk/tambah', 'pages.master.produk-create', 'products.create', 'produk.create');
        Route::get('/produk/{product}/edit', function ($product) {
            $user = auth()->user();
            $user->load(['roles', 'permissions']);

            return view('pages.master.produk-create', ['user' => $user, 'productId' => $product]);
        })->whereNumber('product')->middleware('permission:products.edit')->name('produk.edit');
        $page('/harga', 'pages.master.harga', 'master-data.view', 'harga');
        $page('/kategori', 'pages.master.kategori', 'master-data.view', 'kategori');
        $page('/brand', 'pages.master.brand', 'master-data.view', 'brand');
        $page('/satuan', 'pages.master.satuan', 'master-data.view', 'satuan');
    });

    // Inventori
    Route::prefix('inventori')->name('inventori.')->group(function () use ($page) {
        $page('/gudang', 'pages.inventori.gudang', 'master-data.view', 'gudang');
        $page('/stok', 'pages.inventori.stok', 'product-stocks.index', 'stok');
        $page('/masuk', 'pages.inventori.masuk', 'stock-mutations.index', 'masuk');
        $page('/keluar', 'pages.inventori.keluar', 'stock-mutations.index', 'keluar');
        $page('/transfer', 'pages.inventori.transfer', 'transfers.index', 'transfer');
        $page('/opname', 'pages.inventori.opname', 'stock-mutations.create', 'opname');
        $page('/kartu-stok', 'pages.inventori.kartu-stok', 'stock-mutations.index', 'kartu-stok');
    });

    // Pelanggan & Supplier
    $page('/pelanggan', 'pages.pelanggan', 'customers.index', 'pelanggan');
    $page('/supplier', 'pages.supplier', 'suppliers.index', 'supplier');

    // Pembelian
    Route::prefix('pembelian')->name('pembelian.')->group(function () use ($page) {
        $page('/po', 'pages.pembelian.po', 'purchases.index', 'po');
        $page('/po/buat', 'pages.pembelian.po-create', 'purchases.create', 'po.create');
        $page('/retur', 'pages.pembelian.retur', 'purchase-returns.index', 'retur');
        $page('/retur/buat', 'pages.pembelian.retur-create', 'purchase-returns.create', 'retur.create');
    });

    // Live POS Kasir
    $page('/pos', 'pages.pos', 'pos.access', 'pos');

    // Pengiriman
    $page('/distribusi/do', 'pages.distribusi.do', 'sales.index', 'distribusi.do');

    // Keuangan
    Route::prefix('keuangan')->name('keuangan.')->group(function () use ($page) {
        $page('/kas', 'pages.keuangan.kas', 'cash-transactions.index', 'kas');
        $page('/tagihan', 'pages.keuangan.tagihan', 'cash-transactions.index', 'tagihan');
        $page('/hutang', 'pages.keuangan.hutang', 'payables.index', 'hutang');
    });

    // Laporan
    $page('/laporan', 'pages.laporan', 'reports.analytics', 'laporan');

    // Sistem / Settings
    $page('/sistem', 'pages.sistem', 'settings.view', 'sistem');
});

// Redirect home/dashboard to root if authenticated
Route::redirect('/home', '/');
