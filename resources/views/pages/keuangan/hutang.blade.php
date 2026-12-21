@extends('layouts.app')

@section('content')
<!-- KEUANGAN - PEMBAYARAN HUTANG KE SUPPLIER. Data dari /api/payables, logika di resources/js/payables.js -->
<div id="section-keu-hutang" data-payables class="space-y-6" data-permission="payables.index">
    <div>
        <h2 class="text-2xl font-extrabold tracking-tight">Pembayaran Hutang ke Supplier</h2>
        <p class="text-zinc-500 text-sm mt-0.5">Hutang dihitung dari total pembelian dikurangi pembayaran dan retur. Pembayaran yang sudah dicatat tidak bisa diubah atau dihapus.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white border border-cream-dark rounded-2xl p-5 shadow-sm">
            <span class="text-xs text-zinc-500 font-bold uppercase">Total Hutang</span>
            <p id="hutang-total" class="text-2xl font-black mt-1">Rp 0</p>
        </div>
        <div class="bg-white border border-cream-dark rounded-2xl p-5 shadow-sm">
            <span class="text-xs text-zinc-500 font-bold uppercase">Jatuh Tempo <span id="hutang-due-days">7</span> Hari Ke Depan</span>
            <p id="hutang-due" class="text-2xl font-black mt-1">Rp 0</p>
        </div>
        <div class="bg-white border border-cream-dark rounded-2xl p-5 shadow-sm">
            <span class="text-xs text-zinc-500 font-bold uppercase">Terlambat</span>
            <p id="hutang-overdue" class="text-2xl font-black mt-1 text-red-500">Rp 0</p>
        </div>
    </div>

    <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
        <h3 class="font-bold mb-3">Hutang per Supplier</h3>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">Supplier</th>
                        <th class="py-3 px-4">Pembelian Terbuka</th>
                        <th class="py-3 px-4">Total Hutang</th>
                        <th class="py-3 px-4">Jatuh Tempo</th>
                        <th class="py-3 px-4">Terlambat</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="hutang-summary-body"></tbody>
            </table>
        </div>
    </div>

    <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h3 class="font-bold">Pembelian Belum Lunas</h3>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input id="hutang-search" type="search" placeholder="Cari no. faktur atau supplier" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-1 focus:ring-primary">
                <select id="hutang-filter-supplier" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm"><option value="">Semua supplier</option></select>
                <select id="hutang-filter-status" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    <option value="unpaid">Belum dibayar</option>
                    <option value="partial">Dicicil</option>
                    <option value="overdue">Terlambat</option>
                </select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">No. Faktur</th>
                        <th class="py-3 px-4">Supplier</th>
                        <th class="py-3 px-4">Total</th>
                        <th class="py-3 px-4">Dibayar</th>
                        <th class="py-3 px-4">Sisa Hutang</th>
                        <th class="py-3 px-4">Jatuh Tempo</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="keu-hutang-table-body"></tbody>
            </table>
        </div>
        <div id="hutang-pagination" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"></div>
    </div>
</div>

<!-- Modal pembayaran -->
<x-dialog id="hutang-pay-modal" title="Catat Pembayaran Hutang" size="form" onclose="hutangClosePay()">
    <form id="hutang-pay-form" class="flex flex-col flex-1 min-h-0" novalidate>
        <div class="dlg-body">
            <div class="bg-cream/60 border border-cream-dark rounded-xl px-4 py-3 text-sm">
                <p id="hutang-pay-invoice" class="font-bold text-zinc-900"></p>
                <p class="text-xs text-zinc-500 mt-1">Sisa hutang: <b id="hutang-pay-outstanding" class="text-red-600"></b></p>
            </div>
            <div class="field">
                <label class="field-label" for="hutang-pay-amount">Jumlah Dibayar <span class="text-red-500">*</span></label>
                <div class="flex gap-2">
                    <input id="hutang-pay-amount" name="amount" type="text" inputmode="decimal" required class="field-input flex-1 min-w-0">
                    <button type="button" id="hutang-pay-full" class="btn btn-secondary">Lunasi</button>
                </div>
                <p data-error-for="amount" class="field-error hidden" role="alert"></p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
                <div class="field">
                    <label class="field-label" for="hutang-pay-date">Tanggal Bayar</label>
                    <input id="hutang-pay-date" name="paid_at" type="date" class="field-input">
                    <p data-error-for="paid_at" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="hutang-pay-method">Metode <span class="text-red-500">*</span></label>
                    <input id="hutang-pay-method" name="method" type="text" list="hutang-methods" maxlength="50" required class="field-input">
                    <datalist id="hutang-methods"><option value="Transfer"><option value="Tunai"><option value="Giro"></datalist>
                    <p data-error-for="method" class="field-error hidden" role="alert"></p>
                </div>
            </div>
            <div class="field">
                <label class="field-label" for="hutang-pay-reference">Nomor Referensi</label>
                <input id="hutang-pay-reference" name="reference" type="text" maxlength="255" class="field-input">
                <p data-error-for="reference" class="field-error hidden" role="alert"></p>
            </div>
            <div class="field">
                <label class="field-label" for="hutang-pay-notes">Catatan</label>
                <textarea id="hutang-pay-notes" name="notes" rows="2" class="field-input"></textarea>
            </div>
            <p id="hutang-pay-error" class="hidden field-summary-error" role="alert"></p>
        </div>
        <div class="dlg-footer">
            <button type="button" onclick="hutangClosePay()" class="btn btn-secondary">Batal</button>
            <button type="submit" id="hutang-pay-submit" class="btn btn-primary">Simpan Pembayaran</button>
        </div>
    </form>
</x-dialog>

<!-- Modal riwayat -->
<x-dialog id="hutang-history-modal" title="Riwayat Pembayaran" title-id="hutang-history-title" size="wide" onclose="hutangCloseHistory()">
    <div class="dlg-body">
        <div id="hutang-history-summary" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs"></div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[480px] text-start">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-2 px-3">Tanggal</th><th class="py-2 px-3">Jumlah</th><th class="py-2 px-3">Metode</th><th class="py-2 px-3">Referensi</th><th class="py-2 px-3">Dicatat oleh</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="hutang-history-body"></tbody>
            </table>
        </div>
    </div>
    <x-slot:footer>
        <button type="button" onclick="hutangCloseHistory()" class="btn btn-secondary">Tutup</button>
    </x-slot:footer>
</x-dialog>
@endsection
