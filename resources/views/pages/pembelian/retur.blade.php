@extends('layouts.app')

@section('content')
<!-- RETUR PEMBELIAN. Data dari /api/purchase-returns, logika di resources/js/purchase-returns.js -->
<div id="section-po-retur" data-returns class="space-y-6" data-permission="purchase-returns.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Retur Pembelian</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kembalikan barang ke supplier. Stok gudang berkurang dan hutang supplier ikut turun. Retur yang sudah dicatat tidak bisa diubah atau dihapus.</p>
        </div>
        <a href="{{ route('pembelian.retur.create') }}" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2 w-fit" data-permission="purchase-returns.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Buat Retur Pembelian
        </a>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-6 space-y-4">
        <input id="retur-search" type="search" placeholder="Cari no. retur, no. faktur, atau supplier" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm w-full sm:w-80 focus:outline-none focus:ring-1 focus:ring-primary">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">No. Retur</th>
                        <th class="py-3 px-4">Supplier / Faktur</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Barang</th>
                        <th class="py-3 px-4">Nilai Retur</th>
                        <th class="py-3 px-4">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="po-retur-table-body"></tbody>
            </table>
        </div>
        <div id="retur-pagination" hidden></div>
    </div>
</div>
@endsection
