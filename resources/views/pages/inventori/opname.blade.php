@extends('layouts.app')

@section('content')
<!-- SECTION 3.6: STOCK OPNAME -->
<div id="section-inv-opname" class="space-y-6" data-permission="stock-mutations.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Stock Opname</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Penyesuaian stok berkala antara stok fisik di gudang dengan catatan di sistem.</p>
        </div>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-8 shadow-sm text-center space-y-2">
        <i data-lucide="clipboard-list" class="w-8 h-8 mx-auto text-zinc-400"></i>
        <p class="text-sm font-bold text-zinc-700">Dokumen Stock Opname belum tersedia</p>
        <p class="text-xs text-zinc-500">Endpoint API Stock Opname belum tersedia di backend. Penyesuaian stok langsung tersedia di halaman Stok Real-Time.</p>
    </div>
</div>
@endsection
