@extends('layouts.app')

@section('content')
<!-- SECTION 1: DASHBOARD -->
<div id="section-dashboard" class="space-y-6" data-permission="reports.view">
    <!-- Header -->
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Dashboard Ringkasan</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Pantau hutang supplier dan peringatan stok dari data aktual server.</p>
        </div>
    </div>

    <!-- Stats Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Penjualan Hari Ini</span>
                <div class="w-9 h-9 rounded-lg bg-green-50 flex items-center justify-center text-green-600">
                    <i data-lucide="trending-up" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold" id="dash-sales-summary">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2">API penjualan belum tersedia</p>
        </div>

        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Total Tagihan (Piutang)</span>
                <div class="w-9 h-9 rounded-lg bg-orange-50 flex items-center justify-center text-orange-600">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold" id="dash-receivables">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2">API piutang belum tersedia</p>
        </div>

        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Total Hutang Supplier</span>
                <div class="w-9 h-9 rounded-lg bg-red-50 flex items-center justify-center text-red-600">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold" id="dash-debts">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2" id="dash-debts-sub">Memuat ringkasan hutang...</p>
        </div>

        <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">Safety Stock Alert</span>
                <div class="w-9 h-9 rounded-lg bg-yellow-50 flex items-center justify-center text-yellow-600">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
            </div>
            <p class="text-3xl font-extrabold text-red-600" id="dash-min-stock-alert">-</p>
            <p class="text-xs text-zinc-500 font-medium mt-2">Di bawah reorder point</p>
        </div>
    </div>

    <!-- Stok Minimum Table Alert -->
    <div class="bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-bold text-lg flex items-center gap-3">
                <i data-lucide="shield-alert" class="w-5 h-5 text-red-500"></i>
                Peringatan Stok Minimum &amp; Safety Stock
            </h3>
            <a href="{{ route('inventori.stok') }}" class="text-sm text-primary-dark font-bold hover:underline" data-permission="product-stocks.index">
                Kelola Semua Stok &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-4 px-5">SKU / Nama Produk</th>
                        <th class="py-4 px-5">Gudang</th>
                        <th class="py-4 px-5">Stok Saat Ini</th>
                        <th class="py-4 px-5">Safety Stock</th>
                        <th class="py-4 px-5">Reorder Point</th>
                        <th class="py-4 px-5">Status</th>
                        <th class="py-4 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="dash-min-stock-table-body">
                    <!-- filled from /api/product-stocks & /api/products by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // DASHBOARD SCRIPTS
    function renderDashboard() {
        let tableBody = document.getElementById('dash-min-stock-table-body');
        if (!tableBody) return;
        tableBody.innerHTML = '';

        let lowStockItems = [];
        products.forEach(p => {
            Object.keys(p.stock).forEach(gudang => {
                let qty = p.stock[gudang];
                // simulate safety stock limit
                let safetyLimit = p.category === 'Galon' ? 10 : 30;
                let reorderPoint = safetyLimit * 1.5;

                if (qty <= reorderPoint) {
                    lowStockItems.push({
                        name: p.name,
                        sku: p.sku,
                        gudang: gudang,
                        qty: qty,
                        safety: safetyLimit,
                        rop: reorderPoint,
                        status: qty <= safetyLimit ? 'KRITIS' : 'Reorder Point'
                    });
                }
            });
        });

        lowStockItems.forEach(item => {
            let badgeClass = item.status === 'KRITIS' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-800';
            tableBody.innerHTML += `
                <tr>
                    <td class="py-3 px-4 font-bold">${item.name}<p class="text-[10px] text-zinc-400 font-medium">${item.sku}</p></td>
                    <td class="py-3 px-4 text-zinc-500">${item.gudang}</td>
                    <td class="py-3 px-4 font-extrabold text-sm">${item.qty} Pcs</td>
                    <td class="py-3 px-4 text-zinc-500">${item.safety} Pcs</td>
                    <td class="py-3 px-4 text-zinc-500">${item.rop} Pcs</td>
                    <td class="py-3 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${badgeClass}">${item.status}</span></td>
                    <td class="py-3 px-4 text-right">
                        <button onclick="orderStockSim('${item.name}')" class="bg-primary hover:bg-primary-dark font-bold text-[10px] px-2 py-1 rounded">Reorder</button>
                    </td>
                </tr>
            `;
        });
    }

    async function orderStockSim(name) {
        const confirmed = await Dialog.confirm({
            title: 'Buat PO Otomatis?',
            text: `Ingin membuat Pre-Order otomatis untuk ${name}?`,
            confirmLabel: 'Ya, Buat PO',
            cancelLabel: 'Batal',
        });
        if (confirmed) {
            toast.success('Pre-Order berhasil dibuat dan masuk di modul Pembelian.');
        }
    }

    // CHARTS INITIALIZATION
    let salesChartRef;

    function initCharts() {
        const ctx1 = document.getElementById('salesChart');
        if (!ctx1) return;
        
        salesChartRef = new Chart(ctx1.getContext('2d'), {
            type: 'line',
            data: {
                labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                datasets: [{
                    label: 'Penjualan (Juta Rp)',
                    data: [8.5, 9.2, 7.8, 11.2, 12.4, 15.0, 10.5],
                    borderColor: '#E2AD3B',
                    backgroundColor: 'rgba(248, 194, 78, 0.2)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    }

    function pageInit() {
        renderDashboard();
        initCharts();
    }
</script>
@endpush
