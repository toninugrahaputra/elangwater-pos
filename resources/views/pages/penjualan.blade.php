@extends('layouts.app')

@section('content')
<!-- RIWAYAT PENJUALAN + REKAP. Data dari /api/sales, logika di resources/js/sales.js -->
<div id="section-penjualan" data-sales class="space-y-6" data-permission="sales.index">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Penjualan</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Rekap harian dan riwayat transaksi kasir. Cocokkan angka Tunai dengan uang di laci, dikurangi uang kembalian awal.</p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <label class="text-xs font-bold text-zinc-500">Dari
                <input id="sales-from" type="date" class="field-input block mt-1">
            </label>
            <label class="text-xs font-bold text-zinc-500">Sampai
                <input id="sales-to" type="date" class="field-input block mt-1">
            </label>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white border border-cream-dark p-5 rounded-2xl">
            <p class="text-xs font-bold text-zinc-500">Total Penjualan</p>
            <p class="text-2xl font-extrabold mt-2 tabular-nums" id="recap-total">-</p>
            <p class="text-xs text-zinc-500 mt-1" id="recap-count">&nbsp;</p>
        </div>
        @foreach (['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'] as $method => $label)
        <div class="bg-white border border-cream-dark p-5 rounded-2xl">
            <p class="text-xs font-bold text-zinc-500">{{ $label }}</p>
            <p class="text-2xl font-extrabold mt-2 tabular-nums" id="recap-{{ $method }}">-</p>
            <p class="text-xs text-zinc-500 mt-1" id="recap-{{ $method }}-count">&nbsp;</p>
        </div>
        @endforeach
    </div>
    <div class="flex flex-wrap gap-x-8 gap-y-2 text-sm text-zinc-600 px-1">
        <p>Total diskon: <span class="font-bold text-zinc-900" id="recap-discount">-</span></p>
        <p>Dibatalkan: <span class="font-bold text-zinc-900" id="recap-cancelled">-</span></p>
    </div>

    <div class="bg-white border border-cream-dark rounded-2xl p-6 space-y-4">
        <div class="flex flex-wrap gap-3">
            <input id="sales-search" type="search" aria-label="Cari transaksi" placeholder="Cari no. struk, kasir, atau produk" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm w-full sm:w-80 focus:outline-none focus:ring-1 focus:ring-primary">
            <select id="sales-method" aria-label="Metode pembayaran" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm">
                <option value="">Semua pembayaran</option>
                <option value="cash">Tunai</option>
                <option value="qris">QRIS</option>
                <option value="transfer">Transfer</option>
            </select>
            <select id="sales-status" aria-label="Status transaksi" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm">
                <option value="">Semua status</option>
                <option value="completed">Selesai</option>
                <option value="cancelled">Dibatalkan</option>
            </select>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">No. Struk</th>
                        <th class="py-3 px-4">Kasir</th>
                        <th class="py-3 px-4">Barang</th>
                        <th class="py-3 px-4">Bayar</th>
                        <th class="py-3 px-4">Total</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="sales-table-body"></tbody>
            </table>
        </div>
        <div id="sales-pagination" hidden></div>
    </div>
</div>
@endsection
