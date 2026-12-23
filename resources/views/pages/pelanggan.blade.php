@extends('layouts.app')

@section('content')
<!-- PELANGGAN. Data dari /api/customers, logika di resources/js/customers.js -->
<div id="section-pelanggan" class="space-y-6" data-permission="customers.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pelanggan</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Pembeli langganan toko. Alamatnya terisi otomatis saat pesanan dikirim.</p>
        </div>
        <button type="button" id="customers-add" class="btn btn-primary btn-icon-start shrink-0" data-permission="customers.create"><i data-lucide="plus" class="w-4 h-4 shrink-0"></i> Tambah Pelanggan</button>
    </div>
    <div class="bg-white border border-line rounded-2xl p-6 space-y-4">
        <div class="field max-w-sm">
            <label class="field-label" for="customers-search">Cari</label>
            <input type="search" id="customers-search" class="field-input" autocomplete="off" placeholder="Nama, no. HP, atau alamat">
        </div>
        <div class="overflow-x-auto">
            <table {{ auth()->user()?->canAny(['sales.index', 'customers.edit', 'customers.delete']) ? '' : 'data-no-actions' }} class="w-full min-w-[720px] text-left">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/50">
                        <th class="py-3 px-4">Nama</th>
                        <th class="py-3 px-4">No. HP</th>
                        <th class="py-3 px-4">Alamat</th>
                        <th class="py-3 px-4">Catatan</th>
                        <th class="py-3 px-4"></th>
                    </tr>
                </thead>
                <tbody id="customers-body" class="text-xs divide-y divide-line align-top">
                    <tr><td colspan="5" class="py-10 text-center text-sm text-fg-subtle">Memuat data...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="customers-pagination" hidden></div>
    </div>
</div>
@endsection
