@extends('layouts.app')

@section('content')
@php
    $warehouses = \App\Models\Warehouse::query()->orderByRaw('code = ? asc', [config('pos.warehouse_code')])->orderBy('name')->get(['id', 'name']);
@endphp
<!-- TRANSFER GUDANG. Data dari /api/stock-transfers, logika di resources/js/transfers.js -->
<div id="section-inv-transfer" data-stock-transfers class="space-y-6" data-permission="transfers.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Transfer Gudang</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Pindahkan stok antar gudang. Stok tujuan bertambah setelah barang dikonfirmasi datang.</p>
        </div>
        @can('transfers.create')
        <button type="button" id="transfer-start" class="btn btn-primary shrink-0">Buat Transfer</button>
        @endcan
    </div>

    <!-- Daftar -->
    <div id="transfer-list" class="bg-white border border-line rounded-2xl p-6 space-y-4">
        <select id="transfer-filter" class="field-input sm:w-56" aria-label="Filter status" autocomplete="off">
            <option value="">Semua status</option>
            <option value="sent">Dalam perjalanan</option>
            <option value="received">Diterima</option>
            <option value="cancelled">Dibatalkan</option>
        </select>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/50">
                        <th class="py-3 px-4">No. Transfer</th>
                        <th class="py-3 px-4">Gudang Asal</th>
                        <th class="py-3 px-4">Gudang Tujuan</th>
                        <th class="py-3 px-4">Barang</th>
                        <th class="py-3 px-4">Pengirim</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="transfer-table-body" class="text-xs divide-y divide-line align-top">
                    <tr><td colspan="7" class="py-10 text-center text-sm text-fg-subtle">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="transfer-pagination" hidden></div>
    </div>

    <!-- Buat transfer -->
    <form id="transfer-create" class="mx-auto w-full max-w-3xl bg-white border border-line rounded-2xl p-6 sm:p-7 space-y-5" novalidate hidden>
        <h3 class="text-base font-extrabold">Buat Transfer</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="field">
                <label class="field-label" for="transfer-from">Gudang asal</label>
                <select id="transfer-from" class="field-input">
                    @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="transfer-to">Gudang tujuan</label>
                <select id="transfer-to" class="field-input">
                    @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                </select>
            </div>
        </div>
        <div>
            <p class="field-label">Barang yang dikirim</p>
            <ul id="transfer-rows" class="mt-2 divide-y divide-line border-y border-line"></ul>
            <button type="button" id="transfer-add-row" class="btn btn-secondary mt-4">Tambah Barang</button>
        </div>
        <div class="field">
            <label class="field-label" for="transfer-notes">Catatan (opsional)</label>
            <textarea id="transfer-notes" rows="2" maxlength="255" class="field-input"></textarea>
        </div>
        <p id="transfer-create-error" class="text-sm text-danger-text" role="alert" hidden></p>
        <div class="flex justify-end gap-3">
            <button type="button" data-transfer-back class="btn btn-secondary">Batal</button>
            <button type="submit" id="transfer-submit" class="btn btn-primary">Kirim Barang</button>
        </div>
    </form>

    <!-- Detail dan konfirmasi terima -->
    <div id="transfer-detail" class="mx-auto w-full max-w-3xl space-y-4" hidden>
        <button type="button" data-transfer-back class="text-sm font-bold text-accent-text hover:underline">Kembali ke daftar</button>
        <div class="bg-white border border-line rounded-2xl p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-3"><h3 id="transfer-title" class="text-lg font-extrabold"></h3><span id="transfer-status"></span></div>
                <p id="transfer-route" class="text-sm font-bold"></p>
                <p id="transfer-info" class="text-xs text-fg-subtle"></p>
            </div>
            <div id="transfer-detail-notes" class="space-y-1 text-sm"></div>
            <p id="transfer-help" class="text-xs text-fg-subtle" hidden>Hitung barang yang datang, lalu ubah jumlahnya kalau berbeda dari yang dikirim.</p>
            <ul id="transfer-items" class="divide-y divide-line border-y border-line"></ul>
            <div id="transfer-receive-note-field" class="field" hidden>
                <label class="field-label" for="transfer-receive-note">Catatan penerima</label>
                <textarea id="transfer-receive-note" rows="2" maxlength="255" class="field-input" placeholder="Wajib diisi kalau jumlahnya berbeda"></textarea>
            </div>
            <p id="transfer-receive-error" class="text-sm text-danger-text" role="alert" hidden></p>
            <div id="transfer-actions" class="flex flex-wrap justify-end gap-3" hidden>
                <button type="button" id="transfer-cancel" class="btn btn-danger">Batalkan Transfer</button>
                <button type="button" id="transfer-receive" class="btn btn-primary">Konfirmasi Terima</button>
            </div>
        </div>
    </div>
</div>
@endsection
