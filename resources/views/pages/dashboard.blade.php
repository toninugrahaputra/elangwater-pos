@extends('layouts.app')

@section('content')
<!-- SECTION 1: DASHBOARD -->
<div id="section-dashboard" class="space-y-6" data-permission="reports.view">
    <!-- Header -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Dashboard Ringkasan</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Pantau hutang supplier dan peringatan stok dari data aktual server.</p>
        </div>
    </div>

    <!-- Stats Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Penjualan Hari Ini</span>
                <div class="w-9 h-9 rounded-lg bg-green-50 flex items-center justify-center text-green-600">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold" id="dash-sales-summary">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2" id="dash-sales-sub">Memuat penjualan...</p>
        </div>

        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Total Tagihan (Piutang)</span>
                <div class="w-9 h-9 rounded-lg bg-orange-50 flex items-center justify-center text-orange-600">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold" id="dash-receivables">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2">API piutang belum tersedia</p>
        </div>

        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Total Hutang Supplier</span>
                <div class="w-9 h-9 rounded-lg bg-red-50 flex items-center justify-center text-red-600">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold" id="dash-debts">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2" id="dash-debts-sub">Memuat ringkasan hutang...</p>
        </div>

        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Safety Stock Alert</span>
                <div class="w-9 h-9 rounded-lg bg-yellow-50 flex items-center justify-center text-yellow-600">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold text-red-600" id="dash-min-stock-alert">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2">Di bawah reorder point</p>
        </div>
    </div>

    <!-- Stok Minimum Table Alert -->
    <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-bold text-lg flex items-center gap-3">
                <i data-lucide="shield-alert" class="w-5 h-5 text-red-500"></i>
                Peringatan Stok Minimum &amp; Safety Stock
            </h3>
            <a href="{{ route('inventori.stok') }}" class="text-sm text-primary-dark font-bold hover:underline" data-permission="product-stocks.index">
                Kelola Semua Stok &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-4 px-5">SKU / Nama Produk</th>
                        <th class="py-4 px-5">Gudang</th>
                        <th class="py-4 px-5">Stok Saat Ini</th>
                        <th class="py-4 px-5">Safety Stock</th>
                        <th class="py-4 px-5">Reorder Point</th>
                        <th class="py-4 px-5">Status</th>
                        <th class="py-4 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="dash-min-stock-table-body">
                    <!-- filled from /api/product-stocks & /api/products by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
