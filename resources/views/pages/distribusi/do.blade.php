@extends('layouts.app')

@section('content')
<!-- SECTION 8: DISTRIBUSI & DO -->
<div id="section-dist-do" class="space-y-6" data-permission="sales.create">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Delivery Order (DO)</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Buat DO pengiriman, tunjuk driver, dan perbarui status logistik kiriman air.</p>
        </div>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-8 shadow-sm text-center space-y-2">
        <i data-lucide="truck" class="w-8 h-8 mx-auto text-zinc-400"></i>
        <p class="text-sm font-bold text-zinc-700">Data Delivery Order belum tersedia</p>
        <p class="text-xs text-zinc-500">Endpoint API Delivery Order belum tersedia di backend.</p>
    </div>
</div>
@endsection
