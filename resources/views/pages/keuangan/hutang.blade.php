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
<div id="hutang-pay-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-cream-dark w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="bg-primary p-4 text-zinc-900 flex items-center justify-between">
            <span class="font-bold text-base">Catat Pembayaran Hutang</span>
            <button type="button" onclick="hutangClosePay()" class="p-1 rounded-lg hover:bg-primary-dark" aria-label="Tutup"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="hutang-pay-form" class="p-6 space-y-4" novalidate>
            <div class="bg-cream/50 border border-cream-dark rounded-xl p-3 text-sm">
                <p id="hutang-pay-invoice" class="font-bold"></p>
                <p class="text-xs text-zinc-500 mt-1">Sisa hutang: <b id="hutang-pay-outstanding" class="text-red-500"></b></p>
            </div>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="hutang-pay-amount">Jumlah Dibayar <span class="text-red-500">*</span></label>
                <div class="flex gap-2">
                    <input id="hutang-pay-amount" name="amount" type="text" inputmode="decimal" required class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white">
                    <button type="button" id="hutang-pay-full" class="px-3 rounded-xl border border-cream-dark text-xs font-bold hover:bg-cream whitespace-nowrap">Lunasi</button>
                </div>
                <p data-error-for="amount" class="text-[11px] text-red-600 mt-1 hidden"></p>
            </div>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="hutang-pay-date">Tanggal Bayar</label>
                <input id="hutang-pay-date" name="paid_at" type="date" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm">
                <p data-error-for="paid_at" class="text-[11px] text-red-600 mt-1 hidden"></p>
            </div>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="hutang-pay-method">Metode <span class="text-red-500">*</span></label>
                <input id="hutang-pay-method" name="method" type="text" list="hutang-methods" maxlength="50" required class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm">
                <datalist id="hutang-methods"><option value="Transfer"><option value="Tunai"><option value="Giro"></datalist>
                <p data-error-for="method" class="text-[11px] text-red-600 mt-1 hidden"></p>
            </div>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="hutang-pay-reference">Nomor Referensi</label>
                <input id="hutang-pay-reference" name="reference" type="text" maxlength="255" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm">
                <p data-error-for="reference" class="text-[11px] text-red-600 mt-1 hidden"></p>
            </div>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="hutang-pay-notes">Catatan</label>
                <textarea id="hutang-pay-notes" name="notes" rows="2" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm"></textarea>
            </div>
            <p id="hutang-pay-error" class="hidden text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2" role="alert"></p>
            <div class="flex gap-2 pt-1">
                <button type="button" onclick="hutangClosePay()" class="flex-1 py-2.5 rounded-xl border border-cream-dark text-sm font-bold hover:bg-cream">Batal</button>
                <button type="submit" id="hutang-pay-submit" class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-zinc-900 text-sm font-bold disabled:opacity-60">Simpan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal riwayat -->
<div id="hutang-history-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-cream-dark w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="bg-primary p-4 text-zinc-900 flex items-center justify-between">
            <span id="hutang-history-title" class="font-bold text-base">Riwayat Pembayaran</span>
            <button type="button" onclick="hutangCloseHistory()" class="p-1 rounded-lg hover:bg-primary-dark" aria-label="Tutup"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="p-6 space-y-4">
            <div id="hutang-history-summary" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs"></div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[480px] text-left">
                    <thead>
                        <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                            <th class="py-2 px-3">Tanggal</th><th class="py-2 px-3">Jumlah</th><th class="py-2 px-3">Metode</th><th class="py-2 px-3">Referensi</th><th class="py-2 px-3">Dicatat oleh</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs divide-y divide-cream-dark" id="hutang-history-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
