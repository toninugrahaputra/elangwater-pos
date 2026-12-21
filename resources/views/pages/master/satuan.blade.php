@extends('layouts.app')

@section('content')
<!-- SECTION 2.5: MASTER SATUAN (logika di resources/js/master-data.js) -->
<div id="section-master-satuan" class="space-y-6" data-master="unit" data-permission="units.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Satuan Ukuran</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kelola satuan kemasan/volume (Pcs, Box, Galon, Kardus, Liter, ml).</p>
        </div>
        <button type="button" onclick="masterOpenCreate()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2" data-permission="units.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Satuan
        </button>
    </div>
    <div class="bg-white border border-cream-dark rounded-xl p-4 flex items-center gap-3">
        <i data-lucide="search" class="w-4 h-4 text-zinc-400"></i>
        <input id="master-search" type="search" placeholder="Cari satuan..." class="w-full bg-transparent text-sm focus:outline-none" autocomplete="off">
    </div>
    <div class="bg-white border border-cream-dark rounded-xl p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/40">
                        <th class="py-3 px-4">Nama Satuan</th>
                        <th class="py-3 px-4">Singkatan</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="unit-table-body">
                    <!-- diisi dari API -->
                </tbody>
            </table>
        </div>
        <div id="master-pagination" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between pt-4 border-t border-cream-dark mt-2"></div>
    </div>
</div>
@endsection
