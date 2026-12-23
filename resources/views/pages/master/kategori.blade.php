@extends('layouts.app')

@section('content')
<!-- SECTION 2.3: MASTER KATEGORI (logika di resources/js/master-data.js) -->
<div id="section-master-kategori" class="space-y-6" data-master="category" data-permission="categories.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Kategori Produk</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Klasifikasikan produk Anda untuk memudahkan pencarian dan filter kasir.</p>
        </div>
        <button type="button" onclick="masterOpenCreate()" class="btn btn-primary btn-icon-start shrink-0" data-permission="categories.create">
            <i data-lucide="plus" class="w-4 h-4 shrink-0"></i> Tambah Kategori
        </button>
    </div>
    <div class="bg-white border border-line rounded-xl p-4 flex items-center gap-3">
        <i data-lucide="search" class="w-4 h-4 text-fg-faint"></i>
        <input id="master-search" type="search" placeholder="Cari kategori..." class="w-full bg-transparent text-sm focus:outline-none" autocomplete="off">
    </div>
    <div class="bg-white border border-line rounded-xl p-6">
        <div class="overflow-x-auto">
            <table {{ auth()->user()?->canAny(['categories.edit', 'categories.delete']) ? '' : 'data-no-actions' }} class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/40">
                        <th class="py-3 px-4">Nama Kategori</th>
                        <th class="py-3 px-4">Deskripsi</th>
                        <th class="py-3 px-4">Jumlah Produk</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-line" id="category-table-body">
                    <!-- diisi dari API -->
                </tbody>
            </table>
        </div>
        <div id="master-pagination" hidden></div>
    </div>
</div>
@endsection
