@extends('layouts.app')

@section('content')
<!-- SECTION 8.2: BUKTI KIRIM -->
<div id="section-dist-bukti" class="space-y-6" data-permission="sales.index">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Bukti Kirim Delivery</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Upload dokumentasi foto pengantaran depo/outlet dan tandatangan digital customer.</p>
        </div>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-8 shadow-sm text-center space-y-2">
        <i data-lucide="camera" class="w-8 h-8 mx-auto text-zinc-400"></i>
        <p class="text-sm font-bold text-zinc-700">Data Bukti Kirim belum tersedia</p>
        <p class="text-xs text-zinc-500">Endpoint API Bukti Kirim belum tersedia di backend.</p>
    </div>
</div>
@endsection
