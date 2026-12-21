@extends('layouts.app')

@section('content')
<!-- SECTION 3: INVENTORI - GUDANG (logika di resources/js/master-data.js) -->
<div id="section-inv-gudang" class="space-y-6" data-master="warehouse" data-permission="warehouses.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Multi Gudang / Cabang Depo</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Pantau dan kelola multi gudang fisik penyimpanan air minum Anda.</p>
        </div>
        <button type="button" onclick="masterOpenCreate()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2" data-permission="warehouses.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Gudang Baru
        </button>
    </div>
    <div class="bg-white border border-cream-dark rounded-xl p-4 flex items-center gap-3">
        <i data-lucide="search" class="w-4 h-4 text-zinc-400"></i>
        <input id="master-search" type="search" placeholder="Cari nama, kode, atau PIC..." class="w-full bg-transparent text-sm focus:outline-none" autocomplete="off">
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6" id="warehouse-grid">
        <!-- diisi dari API -->
    </div>
    <div id="master-pagination" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"></div>
</div>
@endsection
