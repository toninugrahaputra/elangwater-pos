@extends('layouts.app')

@section('content')
<!-- DELIVERY ORDER + BUKTI KIRIM. Data dari /api/deliveries, logika di resources/js/deliveries.js -->
<div id="section-dist-do" data-deliveries data-store-name="{{ config('pos.store_name') }}" data-store-logo="{{ asset('images/logo-struk.png') }}" class="space-y-6" data-permission="sales.index">
    <div>
        <h2 class="text-2xl font-extrabold tracking-tight">Delivery Order</h2>
        <p class="text-fg-subtle text-sm mt-0.5">Pengiriman pesanan ke pelanggan. DO dibuat saat pembayaran di kasir atau dari Riwayat Transaksi di Laporan Analitis.</p>
    </div>

    <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
        <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
            <div id="delivery-tabs" class="flex flex-wrap gap-2" role="group" aria-label="Status pengiriman">
                @foreach (['' => 'Semua', 'waiting' => 'Menunggu', 'shipping' => 'Dikirim', 'failed' => 'Gagal', 'delivered' => 'Terkirim', 'cancelled' => 'Dibatalkan'] as $status => $label)
                <button type="button" class="pos-chip" data-status="{{ $status }}" aria-pressed="{{ $status === '' ? 'true' : 'false' }}">{{ $label }} <span class="tabular-nums">0</span></button>
                @endforeach
            </div>
            <input id="delivery-search" type="search" aria-label="Cari DO" placeholder="Cari no. DO, struk, penerima, alamat, driver" class="bg-canvas border border-line rounded-xl px-3 py-2 text-sm w-full xl:w-80 focus:outline-none focus:ring-1 focus:ring-accent-ring">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[960px] text-left">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/50">
                        <th class="py-3 px-4">No. DO</th>
                        <th class="py-3 px-4">Tujuan</th>
                        <th class="py-3 px-4">Barang</th>
                        <th class="py-3 px-4">Jadwal / Driver</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-line align-top" id="delivery-table-body"></tbody>
            </table>
        </div>
        <div id="delivery-pagination" hidden></div>
    </div>
</div>
@endsection
