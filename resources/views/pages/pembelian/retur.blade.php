@extends('layouts.app')

@section('content')
<!-- RETUR PEMBELIAN. Data dari /api/purchase-returns, logika di resources/js/purchase-returns.js -->
<div id="section-po-retur" data-returns class="space-y-6" data-permission="purchase-returns.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Retur Pembelian</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kembalikan barang ke supplier. Stok gudang berkurang dan hutang supplier ikut turun. Retur yang sudah dicatat tidak bisa diubah atau dihapus.</p>
        </div>
        <button type="button" onclick="returOpen()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2" data-permission="purchase-returns.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Buat Retur Pembelian
        </button>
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
        <div id="retur-pagination" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"></div>
    </div>
</div>

<div id="retur-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-cream-dark w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="bg-primary p-4 text-zinc-900 flex items-center justify-between">
            <span class="font-bold text-base">Buat Retur Pembelian</span>
            <button type="button" onclick="returClose()" class="p-1 rounded-lg hover:bg-primary-dark" aria-label="Tutup"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="retur-form" class="p-6 space-y-4" novalidate>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="retur-purchase-search">Pembelian <span class="text-red-500">*</span></label>
                <input id="retur-purchase-search" type="search" placeholder="Cari no. faktur atau supplier" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm mb-2">
                <select id="retur-purchase" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm"></select>
                <p data-error-for="purchase_id" class="text-[11px] text-red-600 mt-1 hidden"></p>
            </div>
            <div id="retur-lines" class="overflow-x-auto"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold text-zinc-500 block mb-1" for="retur-date">Tanggal Retur</label>
                    <input id="retur-date" name="return_date" type="date" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm">
                    <p data-error-for="return_date" class="text-[11px] text-red-600 mt-1 hidden"></p>
                </div>
                <div class="bg-cream/50 border border-cream-dark rounded-xl p-3 text-xs">
                    <span class="text-zinc-500 font-bold uppercase">Perkiraan nilai retur</span>
                    <p id="retur-estimate" class="text-lg font-black mt-1">Rp 0</p>
                    <p class="text-[10px] text-zinc-400">Nilai pasti dihitung sistem saat retur disimpan.</p>
                </div>
            </div>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="retur-notes">Keterangan (misalnya alasan retur)</label>
                <textarea id="retur-notes" name="notes" rows="2" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm"></textarea>
            </div>
            <p id="retur-form-error" class="hidden text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2" role="alert"></p>
            <div class="flex gap-2 pt-1">
                <button type="button" onclick="returClose()" class="flex-1 py-2.5 rounded-xl border border-cream-dark text-sm font-bold hover:bg-cream">Batal</button>
                <button type="submit" id="retur-submit" class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-zinc-900 text-sm font-bold disabled:opacity-60">Simpan Retur</button>
            </div>
        </form>
    </div>
</div>
@endsection
