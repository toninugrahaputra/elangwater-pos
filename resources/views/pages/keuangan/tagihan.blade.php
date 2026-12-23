@extends('layouts.app')

@section('content')
<!-- SECTION 9.2: KEUANGAN - PEMBAYARAN TAGIHAN -->
<div id="section-keu-tagihan" class="space-y-6" data-permission="cash-transactions.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pembayaran Tagihan (Piutang)</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Konfirmasi dan pelunasan piutang outlet/distributor air.</p>
        </div>
    </div>
    <div class="bg-white border border-line rounded-2xl p-8 shadow-sm text-center space-y-2">
        <i data-lucide="receipt" class="w-8 h-8 mx-auto text-fg-faint"></i>
        <p class="text-sm font-bold text-fg-secondary">Data Tagihan Piutang belum tersedia</p>
        <p class="text-xs text-fg-subtle">Endpoint API penjualan dan piutang pelanggan belum tersedia di backend.</p>
    </div>
</div>
@endsection
