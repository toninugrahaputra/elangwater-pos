@extends('layouts.app')

@section('content')
<!-- SECTION 9: KEUANGAN - KAS MASUK KELUAR -->
<div id="section-keu-kas" class="space-y-6" data-permission="cash-transactions.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Kas &amp; Jurnal Keuangan</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Log arus uang tunai dan bank dari server.</p>
        </div>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">No. Jurnal</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Jenis</th>
                        <th class="py-3 px-4">Kategori Jurnal</th>
                        <th class="py-3 px-4">Keterangan</th>
                        <th class="py-3 px-4 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="keu-kas-table-body">
                    <!-- filled from /api/cash-transactions by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
