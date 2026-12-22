@extends('layouts.app')

@section('content')
@php
    $warehouses = \App\Models\Warehouse::query()->orderByRaw('code = ? desc', [config('pos.warehouse_code')])->orderBy('name')->get(['id', 'name']);
    $categories = \App\Models\Category::query()->orderBy('name')->get(['id', 'name']);
    $products = \App\Models\Product::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'sku']);
@endphp
<!-- STOCK OPNAME. Data dari /api/stock-opnames, logika di resources/js/stock-opname.js -->
<div id="section-inv-opname" data-stock-opname class="space-y-6" data-permission="stock-mutations.create">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Stock Opname</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Cocokkan jumlah fisik di gudang dengan catatan sistem. Stok baru dikoreksi setelah disetujui.</p>
        </div>
        <button type="button" id="opname-start" class="btn btn-primary shrink-0">Mulai Opname</button>
    </div>

    <!-- Daftar -->
    <div id="opname-list" class="bg-white border border-cream-dark rounded-2xl p-6 space-y-4">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">No. Opname</th>
                        <th class="py-3 px-4">Dibuat</th>
                        <th class="py-3 px-4">Gudang</th>
                        <th class="py-3 px-4">Dihitung</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody id="opname-table-body" class="text-xs divide-y divide-cream-dark align-top">
                    <tr><td colspan="6" class="py-10 text-center text-sm text-zinc-500">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="opname-pagination" hidden></div>
    </div>

    <!-- Mulai opname -->
    <form id="opname-create" class="mx-auto w-full max-w-2xl bg-white border border-cream-dark rounded-2xl p-6 sm:p-7 space-y-5" novalidate hidden>
        <h3 class="text-base font-extrabold">Mulai Opname</h3>
        <div class="field">
            <label class="field-label" for="opname-warehouse">Gudang</label>
            <select id="opname-warehouse" class="field-input">
                @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label class="field-label" for="opname-scope">Barang yang dihitung</label>
            <select id="opname-scope" class="field-input" autocomplete="off">
                <option value="all">Semua barang</option>
                <option value="category">Satu kategori</option>
                <option value="products">Pilih sendiri</option>
            </select>
        </div>
        <div class="field" id="opname-category-field" hidden>
            <label class="field-label" for="opname-category">Kategori</label>
            <select id="opname-category" class="field-input">
                @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <fieldset id="opname-products-field" class="space-y-3" hidden>
            <legend class="field-label">Pilih barang</legend>
            <input type="search" id="opname-product-search" class="field-input" placeholder="Cari barang" aria-label="Cari barang" autocomplete="off">
            <div id="opname-products" class="max-h-72 overflow-y-auto border border-cream-dark rounded-xl p-3 flex flex-col gap-1">
                @foreach ($products as $p)
                <label class="text-sm py-1.5 cursor-pointer"><input type="checkbox" value="{{ $p->id }}" class="h-4 w-4 mr-2 align-middle accent-primary" autocomplete="off">{{ $p->name }} <span class="text-xs text-zinc-500 font-mono">{{ $p->sku }}</span></label>
                @endforeach
            </div>
        </fieldset>
        <p id="opname-create-error" class="text-sm text-red-600" role="alert" hidden></p>
        <div class="flex justify-end gap-3">
            <button type="button" data-opname-back class="btn btn-secondary">Batal</button>
            <button type="submit" class="btn btn-primary">Mulai Hitung</button>
        </div>
    </form>

    <!-- Penghitungan dan persetujuan -->
    <div id="opname-detail" class="mx-auto w-full max-w-4xl space-y-4" hidden>
        <button type="button" data-opname-back class="text-sm font-bold text-primary-dark hover:underline">Kembali ke daftar</button>
        <div class="bg-white border border-cream-dark rounded-2xl p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-3"><h3 id="opname-title" class="text-lg font-extrabold"></h3><span id="opname-status"></span></div>
                <p id="opname-info" class="text-xs text-zinc-500"></p>
            </div>
            <p id="opname-review-note" class="text-sm font-semibold text-amber-800 bg-amber-100 rounded-xl px-4 py-3" hidden></p>
            <p id="opname-help" class="text-xs text-zinc-500">Isi jumlah fisik segera setelah barang dihitung. Isian tersimpan otomatis, dan barang yang dikosongkan akan dilewati. Kalau menghitung memakai lembar cetak, lakukan saat toko tutup supaya penjualan tidak membuat selisih palsu.</p>
            <p id="opname-progress" class="text-sm font-bold" role="status"></p>
            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <div id="opname-filters" class="flex flex-wrap gap-2" role="group" aria-label="Filter barang">
                    @foreach (['all' => 'Semua', 'todo' => 'Belum dihitung', 'diff' => 'Selisih'] as $value => $label)
                    <button type="button" class="pos-chip" data-filter="{{ $value }}" aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}">{{ $label }} <span class="tabular-nums">0</span></button>
                    @endforeach
                </div>
                <input type="search" id="opname-search" class="field-input md:w-64" placeholder="Cari barang" aria-label="Cari barang di opname" autocomplete="off">
            </div>
            <ul id="opname-items" class="divide-y divide-cream-dark border-y border-cream-dark"></ul>
            <div class="flex flex-wrap justify-end gap-3">
                <button type="button" data-opname-action="cancel" class="btn btn-danger" hidden>Batalkan</button>
                <button type="button" data-opname-action="print" class="btn btn-secondary" hidden>Cetak Lembar Hitung</button>
                <button type="button" data-opname-action="back" class="btn btn-secondary" hidden>Kembalikan</button>
                <button type="button" data-opname-action="submit" class="btn btn-primary" hidden>Ajukan</button>
                <button type="button" data-opname-action="approve" class="btn btn-primary" hidden>Setujui</button>
            </div>
        </div>
    </div>
</div>
@endsection
