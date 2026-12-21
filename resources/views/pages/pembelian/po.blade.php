@extends('layouts.app')

@section('content')
<!-- SECTION 6: PEMBELIAN (Pre-Order / PO) -->
<div id="section-po-buat" class="space-y-6" data-permission="purchases.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Pre-Order Pembelian &amp; Receive Barang</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kelola PO barang ke supplier, persetujuan admin, dan pencatatan penerimaan gudang.</p>
        </div>
        <button type="button" onclick="openPOModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-5 py-3 rounded-2xl flex items-center gap-3" data-permission="purchases.create">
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
        let suppliers = [], warehouses = [], products = [];
        try {
            [suppliers, warehouses, products] = await Promise.all([
                fetchList('/api/suppliers?per_page=100'),
                fetchList('/api/warehouses?per_page=100'),
                fetchList('/api/products?per_page=100'),
            ]);
        } catch (err) {
            toast.error(err.message, 'Gagal Memuat Data');
            return;
        }

        if (!suppliers.length || !warehouses.length || !products.length) {
            toast.warning('Pastikan data supplier, gudang, dan produk sudah tersedia terlebih dahulu.', 'Data Belum Lengkap');
            return;
        }

        const today = new Date().toISOString().slice(0, 10);
        const saved = await Dialog.form({
            title: 'Buat Pre-Order Pembelian',
            submitLabel: 'Simpan PO',
            fields: [
                { name: 'invoice_number', label: 'No. Faktur (opsional)', type: 'text', maxlength: 50, placeholder: 'Kosongkan untuk dibuat otomatis' },
                { name: 'supplier_id', label: 'Supplier', type: 'select', required: true, options: suppliers.map(s => ({ value: s.id, label: s.name })) },
                { name: 'warehouse_id', label: 'Gudang Tujuan', type: 'select', required: true, options: warehouses.map(w => ({ value: w.id, label: w.name })) },
                { name: 'purchase_date', label: 'Tanggal PO', type: 'date', required: true, default: today },
                { name: 'due_date', label: 'Tanggal Jatuh Tempo (opsional)', type: 'date' },
                { name: 'status', label: 'Status', type: 'select', default: 'pending', options: [{ value: 'pending', label: 'Menunggu (Pending)' }, { value: 'completed', label: 'Diterima (Completed)' }] },
                { name: 'product_id', label: 'Produk', type: 'select', required: true, options: products.map(p => ({ value: p.id, label: `${p.name} (${p.sku})` })) },
                { name: 'qty', label: 'Qty', type: 'number', min: 1, step: 1, required: true, placeholder: '1' },
                { name: 'cost_price', label: 'Harga Beli Satuan (Rp)', type: 'number', min: 0, step: '0.01', required: true, placeholder: '0' },
                { name: 'discount', label: 'Diskon (Rp, opsional)', type: 'number', min: 0, step: '0.01', placeholder: '0' },
                { name: 'tax', label: 'Pajak (Rp, opsional)', type: 'number', min: 0, step: '0.01', placeholder: '0' },
            ],
            onSubmit: async (values) => {
                const payload = {
                    invoice_number: values.invoice_number || null,
                    supplier_id: parseInt(values.supplier_id, 10),
                    warehouse_id: parseInt(values.warehouse_id, 10),
                    purchase_date: values.purchase_date,
                    due_date: values.due_date || null,
                    status: values.status || 'pending',
                    discount: values.discount !== null ? parseFloat(values.discount) : 0,
                    tax: values.tax !== null ? parseFloat(values.tax) : 0,
                    items: [{
                        product_id: parseInt(values.product_id, 10),
                        qty: parseInt(values.qty, 10),
                        cost_price: parseFloat(values.cost_price),
                    }],
                };
                const response = await fetch('/api/purchases', {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-XSRF-TOKEN': getXsrfToken(),
                    },
                    body: JSON.stringify(payload),
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const err = new Error(body.message || 'Gagal membuat pembelian.');
                    err.status = response.status;
                    err.errors = body.errors || null;
                    throw err;
                }
                return body;
            },
        });

        if (saved) {
            toast.success('Pre-Order berhasil disimpan.');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
