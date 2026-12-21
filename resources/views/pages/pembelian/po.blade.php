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
        let suppliers = [], warehouses = [], products = [];
        try {
            [suppliers, warehouses, products] = await Promise.all([
                fetchList('/api/suppliers?per_page=100'),
                fetchList('/api/warehouses?per_page=100'),
                fetchList('/api/products?per_page=100'),
            ]);
        } catch (err) {
            Swal.fire('Gagal Memuat Data', err.message, 'error');
            return;
        }

        if (!suppliers.length || !warehouses.length || !products.length) {
            Swal.fire('Data Belum Lengkap', 'Pastikan data supplier, gudang, dan produk sudah tersedia terlebih dahulu.', 'warning');
            return;
        }

        const today = new Date().toISOString().slice(0, 10);
        const res = await Swal.fire({
            title: 'Buat Pre-Order Pembelian',
            html: `
                <select id="po-supp" class="swal2-input">${suppliers.map(s => `<option value="${s.id}">${s.name}</option>`).join('')}</select>
                <select id="po-wh" class="swal2-input">${warehouses.map(w => `<option value="${w.id}">${w.name}</option>`).join('')}</select>
                <input id="po-date" class="swal2-input" type="date" value="${today}">
                <select id="po-prod" class="swal2-input">${products.map(p => `<option value="${p.id}" data-cost="${p.cost_price ?? p.purchase_price ?? 0}">${p.name} (${p.sku})</option>`).join('')}</select>
                <input id="po-qty" class="swal2-input" type="number" min="1" step="1" placeholder="Qty">
                <input id="po-cost" class="swal2-input" type="number" min="0" step="0.01" placeholder="Harga Beli Satuan (Rp)">
            `,
            showCancelButton: true,
            confirmButtonText: 'Simpan PO',
            cancelButtonText: 'Batal',
            preConfirm: async () => {
                const qty = parseInt(document.getElementById('po-qty').value, 10);
                const cost = parseFloat(document.getElementById('po-cost').value);
                if (!qty || qty < 1 || Number.isNaN(cost) || cost < 0) {
                    Swal.showValidationMessage('Qty dan harga beli satuan wajib diisi dengan benar.');
                    return false;
                }
                const payload = {
                    supplier_id: parseInt(document.getElementById('po-supp').value, 10),
                    warehouse_id: parseInt(document.getElementById('po-wh').value, 10),
                    purchase_date: document.getElementById('po-date').value,
                    items: [{
                        product_id: parseInt(document.getElementById('po-prod').value, 10),
                        qty,
                        cost_price: cost,
                    }],
                };
                try {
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
                        const firstError = body.errors ? Object.values(body.errors)[0]?.[0] : null;
                        Swal.showValidationMessage(firstError || body.message || 'Gagal membuat pembelian.');
                        return false;
                    }
                    return body;
                } catch (e) {
                    Swal.showValidationMessage(e.message || 'Gagal terhubung ke server.');
                    return false;
                }
            }
        });

        if (res.isConfirmed) {
            Swal.fire('Berhasil', 'Pre-Order berhasil disimpan!', 'success');
            if (typeof loadDashboardData === 'function') {
                loadDashboardData();
            }
        }
    }
</script>
@endpush
