@extends('layouts.app')

@section('content')
<!-- SECTION 1: DASHBOARD. Isi per role ditentukan DashboardService, dirender resources/js/dashboard.js -->
<div id="section-dashboard" class="space-y-6" data-permission="reports.view">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Dashboard</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Halo, {{ $user->name }}. Ini ringkasan untuk pekerjaanmu hari ini.</p>
        </div>
    </div>

    <div id="dash-cards" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6" aria-busy="true" aria-live="polite">
        @for ($i = 0; $i < 4; $i++)
            <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow animate-pulse motion-reduce:animate-none" aria-hidden="true">
                <div class="h-3 w-1/2 rounded bg-cream-dark mb-6"></div>
                <div class="h-6 w-2/3 rounded bg-cream-dark"></div>
                <div class="h-3 w-1/3 rounded bg-cream-dark mt-4"></div>
            </div>
        @endfor
    </div>

    <!-- Transaksi kasir sendiri hari ini -->
    <div id="dash-my-sales" hidden class="bg-white border border-cream-dark p-6 rounded-2xl shadow">
        <div class="flex items-center justify-between gap-4 mb-5">
            <h3 class="font-bold text-lg flex items-center gap-3">
                <i data-lucide="receipt" class="w-5 h-5 text-primary-dark"></i>
                Transaksi Terakhir Saya
            </h3>
            <a href="{{ route('pos') }}" class="btn btn-primary" data-permission="pos.access">Buka Kasir</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-4 px-5">No. Struk</th>
                        <th class="py-4 px-5">Jam</th>
                        <th class="py-4 px-5">Pelanggan</th>
                        <th class="py-4 px-5">Pembayaran</th>
                        <th class="py-4 px-5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="dash-my-sales-body"></tbody>
            </table>
        </div>
    </div>

    <!-- Stok yang sudah mencapai Stok Minimum -->
    <div id="dash-low-stock" class="bg-white border border-cream-dark p-6 rounded-2xl shadow">
        <div class="flex items-center justify-between gap-4 mb-5">
            <h3 class="font-bold text-lg flex items-center gap-3">
                <i data-lucide="shield-alert" class="w-5 h-5 text-red-500"></i>
                Stok Menipis
            </h3>
            <a href="{{ route('inventori.stok') }}" class="text-sm text-primary-dark font-bold hover:underline" data-permission="product-stocks.index">
                Lihat Semua Stok &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-4 px-5">Produk</th>
                        <th class="py-4 px-5">Gudang</th>
                        <th class="py-4 px-5">Stok Saat Ini</th>
                        <th class="py-4 px-5">Stok Minimum</th>
                        <th class="py-4 px-5">Status</th>
                        @can('purchases.create')
                            <th class="py-4 px-5 text-right">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="dash-min-stock-table-body"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection
