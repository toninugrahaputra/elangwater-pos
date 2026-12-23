@extends('layouts.app')

@section('content')
<!-- SECTION 6: PEMBELIAN (Pre-Order / PO) -->
<div id="section-po-buat" class="space-y-6" data-permission="purchases.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pre-Order Pembelian &amp; Receive Barang</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Kelola PO barang ke supplier, persetujuan admin, dan pencatatan penerimaan gudang. Hutang ke supplier tercatat saat barang diterima.</p>
        </div>
        <a href="{{ route('pembelian.po.create') }}" class="btn btn-primary btn-icon-start shrink-0" data-permission="purchases.create">
            <i data-lucide="shopping-bag" class="w-4 h-4 shrink-0"></i> Buat Pre-Order
        </a>
    </div>
    <div class="bg-white border border-line rounded-2xl p-6">
        <div class="overflow-x-auto">
            <table {{ auth()->user()?->canAny(['purchases.receive']) ? '' : 'data-no-actions' }} class="w-full min-w-[860px] text-left">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/50">
                        <th class="py-3 px-4">No. Faktur / PO</th>
                        <th class="py-3 px-4">Supplier</th>
                        <th class="py-3 px-4">Tanggal PO</th>
                        <th class="py-3 px-4">Item &amp; Qty</th>
                        <th class="py-3 px-4">Total Biaya</th>
                        <th class="py-3 px-4">Status PO</th>
                        <th class="py-3 px-4">Pembayaran</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-line" id="po-table-body">
                    <!-- filled from /api/purchases by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
