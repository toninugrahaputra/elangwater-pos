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

<x-dialog id="retur-modal" title="Buat Retur Pembelian" size="wide" onclose="returClose()">
    <form id="retur-form" class="flex flex-col flex-1 min-h-0" novalidate>
        <div class="dlg-body">
            <div class="field">
                <label class="field-label" for="retur-purchase-search">Pembelian <span class="text-red-500">*</span></label>
                <input id="retur-purchase-search" type="search" placeholder="Cari no. faktur atau supplier" class="field-input">
                <select id="retur-purchase" class="field-input"></select>
                <p data-error-for="purchase_id" class="field-error hidden" role="alert"></p>
            </div>
            <div id="retur-lines" class="overflow-x-auto"></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
                <div class="field">
                    <label class="field-label" for="retur-date">Tanggal Retur</label>
                    <input id="retur-date" name="return_date" type="date" class="field-input">
                    <p data-error-for="return_date" class="field-error hidden" role="alert"></p>
                </div>
                <div class="bg-cream/60 border border-cream-dark rounded-xl px-4 py-3 text-xs">
                    <span class="text-zinc-500 font-bold uppercase">Perkiraan nilai retur</span>
                    <p id="retur-estimate" class="text-lg font-black mt-1">Rp 0</p>
                    <p class="text-[11px] text-zinc-500">Nilai pasti dihitung sistem saat retur disimpan.</p>
                </div>
            </div>
            <div class="field">
                <label class="field-label" for="retur-notes">Keterangan (misalnya alasan retur)</label>
                <textarea id="retur-notes" name="notes" rows="2" class="field-input"></textarea>
            </div>
            <p id="retur-form-error" class="hidden field-summary-error" role="alert"></p>
        </div>
        <div class="dlg-footer">
            <button type="button" onclick="returClose()" class="btn btn-secondary">Batal</button>
            <button type="submit" id="retur-submit" class="btn btn-primary">Simpan Retur</button>
        </div>
    </form>
</x-dialog>
@endsection
