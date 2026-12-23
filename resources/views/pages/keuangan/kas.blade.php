@extends('layouts.app')

@section('content')
@php
    $in = \App\Services\CashService::IN;
    $out = \App\Services\CashService::OUT;
@endphp
<!-- KAS MASUK & KELUAR. Data dari /api/cash-transactions, logika di resources/js/cash.js -->
<div id="section-keu-kas" data-cash data-categories="{{ json_encode(['in' => $in, 'out' => $out]) }}" class="space-y-6" data-permission="cash-transactions.index">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Kas Masuk &amp; Keluar</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Penjualan dan pembayaran supplier masuk otomatis. Catat sendiri modal dan pengeluaran toko.</p>
        </div>
        <div class="flex flex-wrap gap-3" data-permission="cash-transactions.create">
            <button type="button" data-cash-new="transfer" class="btn btn-secondary">Pindah Saldo</button>
            <button type="button" data-cash-new="in" class="btn btn-secondary">Kas Masuk</button>
            <button type="button" data-cash-new="out" class="btn btn-primary">Kas Keluar</button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach (['cash' => ['Saldo Tunai', 'Uang di laci'], 'bank' => ['Saldo Bank', 'QRIS dan transfer']] as $account => [$label, $hint])
        <div class="bg-white border border-line rounded-2xl p-6">
            <p class="text-sm font-bold">{{ $label }} <span class="font-medium text-fg-subtle">({{ $hint }})</span></p>
            <p id="cash-{{ $account }}-closing" class="text-2xl font-extrabold tabular-nums mt-1">Rp 0</p>
            <p id="cash-{{ $account }}-detail" class="text-xs text-fg-subtle mt-1"></p>
        </div>
        @endforeach
    </div>

    <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="field"><label class="field-label" for="cash-from">Dari</label><input type="date" id="cash-from" class="field-input"></div>
            <div class="field"><label class="field-label" for="cash-to">Sampai</label><input type="date" id="cash-to" class="field-input"></div>
            <div class="field"><label class="field-label" for="cash-type">Jenis</label>
                <select id="cash-type" class="field-input" autocomplete="off"><option value="">Semua</option><option value="in">Masuk</option><option value="out">Keluar</option></select></div>
            <div class="field"><label class="field-label" for="cash-account">Akun</label>
                <select id="cash-account" class="field-input" autocomplete="off"><option value="">Semua</option><option value="cash">Tunai</option><option value="bank">Bank</option></select></div>
            <div class="field col-span-2 lg:col-span-1"><label class="field-label" for="cash-category">Kategori</label>
                <select id="cash-category" class="field-input" autocomplete="off"><option value="">Semua</option>
                    @foreach (\App\Services\CashService::categories() as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select></div>
        </div>
        <div class="overflow-x-auto">
            <table {{ auth()->user()?->canAny(['cash-transactions.delete']) ? '' : 'data-no-actions' }} class="w-full min-w-[820px] text-left">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/50">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Nomor</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Akun</th>
                        <th class="py-3 px-4">Oleh</th>
                        <th class="py-3 px-4 text-right">Jumlah</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody id="cash-table-body" class="text-xs divide-y divide-line align-top">
                    <tr><td colspan="7" class="py-10 text-center text-sm text-fg-subtle">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="cash-pagination" hidden></div>
    </div>
</div>
@endsection
