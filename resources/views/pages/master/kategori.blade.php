@extends('layouts.app')

@section('content')
<!-- SECTION 2.3: MASTER KATEGORI (logika di resources/js/master-data.js) -->
<div id="section-master-kategori" class="space-y-6" data-master="category" data-permission="categories.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Kategori Produk</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Klasifikasikan produk Anda untuk memudahkan pencarian dan filter kasir.</p>
        </div>
        <button type="button" onclick="masterOpenCreate()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2" data-permission="categories.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Kategori
        </button>
    </div>
    <div class="bg-white border border-cream-dark rounded-xl p-4 flex items-center gap-3">
        <i data-lucide="search" class="w-4 h-4 text-zinc-400"></i>
        <input id="master-search" type="search" placeholder="Cari kategori..." class="w-full bg-transparent text-sm focus:outline-none" autocomplete="off">
    </div>
    <div class="bg-white border border-cream-dark rounded-xl p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/40">
                        <th class="py-3 px-4">Nama Kategori</th>
                        <th class="py-3 px-4">Deskripsi</th>
                        <th class="py-3 px-4">Jumlah Produk</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="category-table-body">
                    <!-- diisi dari API -->
                </tbody>
            </table>
        </div>
        <div id="master-pagination" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between pt-4 border-t border-cream-dark mt-2"></div>
    </div>
</div>
@endsection
