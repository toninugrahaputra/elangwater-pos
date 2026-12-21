@extends('layouts.app')

@section('content')
<!-- SECTION 2.2: MASTER HARGA (Skema Harga) -->
<div id="section-master-harga" class="space-y-6" data-permission="products.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Skema Level Harga</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Atur skema penentuan harga bertingkat untuk Retail, Agen, dan Distributor.</p>
        </div>
    </div>

    <div class="bg-white border border-cream-dark rounded-2xl p-8 shadow-sm text-center space-y-2">
        <i data-lucide="tag" class="w-8 h-8 mx-auto text-zinc-400"></i>
        <p class="text-sm font-bold text-zinc-700">Konfigurasi skema harga global belum tersedia</p>
        <p class="text-xs text-zinc-500">Endpoint API pengaturan skema harga belum tersedia. Harga per produk dikelola langsung di menu Data Produk.</p>
    </div>
</div>
@endsection
