@extends('layouts.app')

@section('content')
<!-- SECTION 6: PEMBELIAN (Pre-Order / PO) -->
<div id="section-po-buat" class="space-y-6" data-permission="purchases.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pre-Order Pembelian &amp; Receive Barang</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kelola PO barang ke supplier, persetujuan admin, dan pencatatan penerimaan gudang.</p>
        </div>
        <button onclick="openPOModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-5 py-3 rounded-2xl flex items-center gap-3" data-permission="purchases.create">
            <i data-lucide="shopping-bag" class="w-4 h-4"></i> Buat Pre-Order
        </button>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-6">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">No. Faktur / PO</th>
                        <th class="py-3 px-4">Supplier</th>
                        <th class="py-3 px-4">Tanggal PO</th>
                        <th class="py-3 px-4">Item &amp; Qty</th>
                        <th class="py-3 px-4">Total Biaya</th>
                        <th class="py-3 px-4">Status PO</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="po-table-body">
                    <!-- filled from /api/purchases by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function getXsrfToken() {
        const match = document.cookie.match(/(^| )XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[2]) : '';
    }

    async function fetchList(url) {
        const res = await fetch(url, { credentials: 'include', headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`Gagal memuat ${url} (HTTP ${res.status})`);
        const json = await res.json();
        return Array.isArray(json.data) ? json.data : (json.data?.data ?? []);
    }

    async function openPOModal() {
        const values = await Dialog.form({
            title: 'Buat Pre-Order Pembelian',
            submitLabel: 'Ajukan PO',
            fields: [
                { name: 'supplier', label: 'Supplier', type: 'select', required: true, options: suppliers.map(s => s.name) },
                { name: 'item', label: 'Item / Deskripsi', type: 'text', required: true, placeholder: 'e.g. 5.000 Pcs Tutup Galon' },
                { name: 'cost', label: 'Estimasi Total Biaya (Rupiah)', type: 'number', min: 1, step: 1, required: true, placeholder: '0' },
            ],
        });
        if (values) {
            purchasing.unshift({
                poNo: 'PO-2026-0' + (14 + purchasing.length),
                supplier: values.supplier,
                date: new Date().toISOString().slice(0, 10),
                item: values.item,
                totalCost: parseInt(values.cost, 10) || 0,
                status: 'Approved'
            });
            renderPembelian();
            toast.success('PO berhasil dibuat & menunggu barang datang dari supplier.', 'PO Diajukan');
        }
    }

    function receiveGoodsSim(poNo) {
        let po = purchasing.find(p => p.poNo === poNo);
        po.status = 'Received';
        renderPembelian();

        // Add to debts
        let sup = suppliers.find(s => s.name === po.supplier);
        if (sup) sup.debt += po.totalCost;

        toast.success('Persediaan gudang ter-update dan hutang outstanding supplier dicatat.', 'Barang Diterima');
    }

    function pageInit() {
        renderPembelian();
    }
</script>
@endpush
