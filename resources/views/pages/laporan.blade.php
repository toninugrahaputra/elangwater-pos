@extends('layouts.app')

@section('content')
<!-- SECTION 10: LAPORAN ANALITIS -->
<div id="section-laporan" class="space-y-6" data-permission="reports.analytics">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Laporan Analitis & Performance</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Analisis tren data komprehensif, ekspor laporan penjualan, barang, & laba rugi.</p>
        </div>
    </div>

    <!-- Report Submodules tab-bar -->
    <div class="bg-white p-2 rounded-xl border border-cream-dark flex flex-wrap gap-1">
        <button onclick="switchLaporanSubTab('laporan-penjualan', 'riwayat')" id="btn-rep-sales" data-permission="sales.index" class="laporan-subtab-btn flex-1 min-w-[120px] py-2 text-xs font-bold rounded-lg transition-all bg-primary text-zinc-900 shadow-sm">Penjualan</button>
        <button onclick="switchLaporanSubTab('laporan-inventori', 'stok-tanggal')" id="btn-rep-inv" class="laporan-subtab-btn flex-1 min-w-[120px] py-2 text-xs font-bold rounded-lg transition-all text-zinc-600 hover:bg-cream">Inventori / Stok</button>
        <button onclick="switchLaporanSubTab('laporan-pembelian', 'pembelian-supplier')" id="btn-rep-buy" class="laporan-subtab-btn flex-1 min-w-[120px] py-2 text-xs font-bold rounded-lg transition-all text-zinc-600 hover:bg-cream">Pembelian Supplier</button>
        <button onclick="switchLaporanSubTab('laporan-pelanggan', 'top-customer')" id="btn-rep-cust" data-permission="sales.index" class="laporan-subtab-btn flex-1 min-w-[120px] py-2 text-xs font-bold rounded-lg transition-all text-zinc-600 hover:bg-cream">Top Pelanggan</button>
        <button onclick="switchLaporanSubTab('laporan-keuangan', 'pendapatan')" id="btn-rep-fin" data-permission="sales.index" class="laporan-subtab-btn flex-1 min-w-[120px] py-2 text-xs font-bold rounded-lg transition-all text-zinc-600 hover:bg-cream">Laba Rugi & Kas</button>
    </div>

    <!-- SUB-REPORT: PENJUALAN -->
    <div id="laporan-penjualan" data-permission="sales.index" class="space-y-4 laporan-sub-pane">
        <div class="bg-white p-4 rounded-xl border border-cream-dark flex flex-wrap gap-4 items-center justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <label class="text-xs font-bold text-zinc-500">Jenis Laporan Penjualan:</label>
                <select id="sel-rep-sales" onchange="loadReport('penjualan', this.value)" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2 w-64 font-bold focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
                    <option value="riwayat">Riwayat Transaksi</option>
                    <option value="penjualan-harian">Penjualan Harian</option>
                    <option value="penjualan-bulanan">Penjualan Bulanan</option>
                    <option value="penjualan-tahunan">Penjualan Tahunan</option>
                    <option value="penjualan-sku">Penjualan Per SKU</option>
                    <option value="penjualan-kategori">Penjualan Per Kategori</option>
                    <option value="penjualan-brand">Penjualan Per Brand</option>
                    <option value="penjualan-customer">Penjualan Per Customer</option>
                    <option value="produk-terlaris">Produk Terlaris</option>
                    <option value="produk-kurang-laku">Produk Kurang Laku</option>
                </select>
                <label class="text-xs font-bold text-zinc-500 flex items-center gap-2">Dari
                    <input id="sales-from" type="date" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2">
                </label>
                <label class="text-xs font-bold text-zinc-500 flex items-center gap-2">Sampai
                    <input id="sales-to" type="date" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2">
                </label>
            </div>
            <button type="button" onclick="exportOpen('penjualan')" data-permission="reports.export" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-xs flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Ekspor CSV
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-white border border-cream-dark p-5 rounded-2xl">
                <p class="text-xs font-bold text-zinc-500">Total Penjualan</p>
                <p class="text-2xl font-extrabold mt-2 tabular-nums" id="recap-total">-</p>
                <p class="text-xs text-zinc-500 mt-1" id="recap-count">&nbsp;</p>
            </div>
            @foreach (['cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'] as $method => $label)
            <div class="bg-white border border-cream-dark p-5 rounded-2xl">
                <p class="text-xs font-bold text-zinc-500">{{ $label }}</p>
                <p class="text-2xl font-extrabold mt-2 tabular-nums" id="recap-{{ $method }}">-</p>
                <p class="text-xs text-zinc-500 mt-1" id="recap-{{ $method }}-count">&nbsp;</p>
            </div>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-x-8 gap-y-2 text-sm text-zinc-600 px-1">
            <p>Total diskon: <span class="font-bold text-zinc-900" id="recap-discount">-</span></p>
            <p>Dibatalkan: <span class="font-bold text-zinc-900" id="recap-cancelled">-</span></p>
        </div>


        <div class="bg-white border border-cream-dark rounded-2xl p-6 space-y-4" id="sales-history">
            <div class="flex flex-wrap gap-3">
                <input id="sales-search" type="search" aria-label="Cari transaksi" placeholder="Cari no. struk, kasir, atau produk" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm w-full sm:w-80 focus:outline-none focus:ring-1 focus:ring-primary">
                <select id="sales-method" aria-label="Metode pembayaran" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm">
                    <option value="">Semua pembayaran</option>
                    <option value="cash">Tunai</option>
                    <option value="qris">QRIS</option>
                    <option value="transfer">Transfer</option>
                </select>
                <select id="sales-status" aria-label="Status transaksi" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    <option value="completed">Selesai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-left">
                    <thead>
                        <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                            <th class="py-3 px-4">No. Struk</th>
                            <th class="py-3 px-4">Kasir</th>
                            <th class="py-3 px-4">Barang</th>
                            <th class="py-3 px-4">Bayar</th>
                            <th class="py-3 px-4">Total</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4"></th>
                        </tr>
                    </thead>
                    <tbody class="text-xs divide-y divide-cream-dark" id="sales-table-body"></tbody>
                </table>
            </div>
            <div id="sales-pagination" hidden></div>
        </div>

        <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm" id="sales-report" hidden>
            <div class="relative h-64 mb-4" id="sales-chart-box">
                <canvas id="reportSalesChart"></canvas>
            </div>
            <div class="overflow-x-auto" id="table-rep-sales-container">
                <!-- Filled dynamically -->
            </div>
        </div>
    </div>

    <!-- SUB-REPORT: INVENTORI -->
    <div id="laporan-inventori" class="hidden space-y-4 laporan-sub-pane">
        <div class="bg-white p-4 rounded-xl border border-cream-dark flex flex-wrap gap-4 items-center justify-between">
            <div class="flex items-center gap-3">
                <label class="text-xs font-bold text-zinc-500">Jenis Laporan Inventori:</label>
                <select id="sel-rep-inv" onchange="loadReport('inventori', this.value)" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2 w-64 font-bold focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
                    <option value="stok-tanggal">Stok Saat Ini</option>
                    <option value="stok-masuk">Stok Masuk</option>
                    <option value="stok-keluar">Stok Keluar</option>
                    <option value="qty-produk-keluar">Qty Produk Keluar</option>
                    <option value="sisa-stok">Sisa Stok Produk</option>
                    <option value="sisa-stok-grup">Sisa Stok Grup Produk</option>
                    <option value="usia-stok">Usia Stok</option>
                    <option value="pergerakan-stok">Pergerakan Stok</option>
                    <option value="value-pergerakan">Value Pergerakan Stok</option>
                    <option value="peringatan-stok">Peringatan Sisa Stok</option>
                    <option value="fifo-compare">Perbandingan Stok & FIFO</option>
                    <option value="perubahan-harga">Perubahan Harga</option>
                </select>
            </div>
            <button type="button" onclick="exportOpen('inventori')" data-permission="reports.export" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-xs flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Ekspor CSV
            </button>
        </div>

        <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
            <div class="overflow-x-auto" id="table-rep-inv-container">
                <!-- Filled dynamically -->
            </div>
        </div>
    </div>

    <!-- SUB-REPORT: PEMBELIAN -->
    <div id="laporan-pembelian" class="hidden space-y-4 laporan-sub-pane">
        <div class="bg-white p-4 rounded-xl border border-cream-dark flex flex-wrap gap-4 items-center justify-between">
            <div class="flex items-center gap-3">
                <label class="text-xs font-bold text-zinc-500">Jenis Laporan Pembelian:</label>
                <select id="sel-rep-buy" onchange="loadReport('pembelian', this.value)" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2 w-64 font-bold focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
                    <option value="pembelian-supplier">Pembelian Per Supplier</option>
                    <option value="pembelian-produk">Pembelian Per Produk</option>
                </select>
            </div>
            <button type="button" onclick="exportOpen('pembelian')" data-permission="reports.export" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-xs flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Ekspor CSV
            </button>
        </div>

        <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
            <div class="relative h-48 mb-4">
                <canvas id="reportPurchaseChart"></canvas>
            </div>
            <div class="overflow-x-auto" id="table-rep-buy-container">
                <!-- Filled dynamically -->
            </div>
        </div>
    </div>

    <!-- SUB-REPORT: PELANGGAN -->
    <div id="laporan-pelanggan" data-permission="sales.index" class="hidden space-y-4 laporan-sub-pane">
        <div class="bg-white p-4 rounded-xl border border-cream-dark flex flex-wrap gap-4 items-center justify-between">
            <div class="flex items-center gap-3">
                <label class="text-xs font-bold text-zinc-500">Jenis Laporan Pelanggan:</label>
                <select id="sel-rep-cust" onchange="loadReport('pelanggan', this.value)" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2 w-64 font-bold focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
                    <option value="top-customer">Top Customer</option>
                    <option value="customer-aktif">Customer Aktif</option>
                    <option value="customer-tidak-aktif">Customer Tidak Aktif</option>
                </select>
            </div>
        </div>

        <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
            <div class="overflow-x-auto" id="table-rep-cust-container">
                <!-- Filled dynamically -->
            </div>
        </div>
    </div>

    <!-- SUB-REPORT: KEUANGAN -->
    <div id="laporan-keuangan" data-permission="sales.index" class="hidden space-y-4 laporan-sub-pane">
        <div class="bg-white p-4 rounded-xl border border-cream-dark flex flex-wrap gap-4 items-center justify-between">
            <div class="flex flex-wrap items-center gap-3">
                <label class="text-xs font-bold text-zinc-500">Jenis Laporan Keuangan:</label>
                <select id="sel-rep-fin" onchange="loadReport('keuangan', this.value)" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2 w-64 font-bold focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
                    <option value="pendapatan">Pendapatan</option>
                    <option value="laba-kotor">Laba Kotor</option>
                    <option value="laba-bersih">Laba Bersih</option>
                    <option value="arus-kas">Arus Kas</option>
                    <option value="pengeluaran">Pengeluaran</option>
                </select>
                <label class="text-xs font-bold text-zinc-500 flex items-center gap-2">Dari
                    <input id="fin-from" type="date" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2">
                </label>
                <label class="text-xs font-bold text-zinc-500 flex items-center gap-2">Sampai
                    <input id="fin-to" type="date" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2">
                </label>
            </div>
            <button type="button" onclick="exportOpen('penjualan')" data-permission="reports.export" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-xs flex items-center gap-2">
                <i data-lucide="download" class="w-4 h-4"></i> Ekspor CSV
            </button>
        </div>

        <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
            <div class="overflow-x-auto" id="table-rep-fin-container">
                <!-- Filled dynamically -->
            </div>
        </div>
    </div>
</div>
<x-export-modal />
@endsection

@push('scripts')
<script>
    // LAPORAN SUBTAB
    function switchLaporanSubTab(paneId, defaultReport) {
        document.querySelectorAll('.laporan-sub-pane').forEach(p => p.classList.add('hidden'));
        document.getElementById(paneId).classList.remove('hidden');

        document.querySelectorAll('.laporan-subtab-btn').forEach(btn => {
            btn.className = "laporan-subtab-btn flex-1 py-2 text-xs font-bold rounded-lg transition-all text-zinc-600 hover:bg-cream";
        });
        
        const btnMap = {
            'laporan-penjualan': 'btn-rep-sales',
            'laporan-inventori': 'btn-rep-inv',
            'laporan-pembelian': 'btn-rep-buy',
            'laporan-pelanggan': 'btn-rep-cust',
            'laporan-keuangan': 'btn-rep-fin'
        };
        const targetBtn = document.getElementById(btnMap[paneId]);

        if (targetBtn) {
            targetBtn.className = "laporan-subtab-btn flex-1 py-2 text-xs font-bold rounded-lg transition-all bg-primary text-zinc-900 shadow-sm";
        }

        let category = paneId.replace('laporan-', '');
        let selectId = '';
        if (category === 'penjualan') selectId = 'sel-rep-sales';
        else if (category === 'inventori') selectId = 'sel-rep-inv';
        else if (category === 'pembelian') selectId = 'sel-rep-buy';
        else if (category === 'pelanggan') selectId = 'sel-rep-cust';
        else if (category === 'keuangan') selectId = 'sel-rep-fin';

        if (selectId) {
            let sel = document.getElementById(selectId);
            sel.value = defaultReport;
            loadReport(category, defaultReport);
        }
    }

    const escRep = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function apiGet(url) {
        const res = await fetch(url, { credentials: 'include', headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const json = await res.json();
        return Array.isArray(json.data) ? json.data : (json.data?.data ?? []);
    }

    function emptyNotice(text) {
        return `<div class="py-10 text-center text-sm text-zinc-500">${escRep(text)}</div>`;
    }

    // DYNAMIC REPORT GENERATOR (tanpa data dummy)
    async function loadReport(category, reportType) {
        // Penjualan dan keuangan: resources/js/sales.js
        if (category === 'penjualan' || category === 'keuangan') {
            if (hasPermission('sales.index')) window.salesReport.load(category, reportType);
            return;
        }

        if (category === 'pelanggan') { // resources/js/customers.js
            if (hasPermission('sales.index')) window.customerReport.load(reportType);
            return;
        }

        const containerId = 'table-rep-' + (category === 'penjualan' ? 'sales' : (category === 'inventori' ? 'inv' : (category === 'pembelian' ? 'buy' : (category === 'pelanggan' ? 'cust' : 'fin')))) + '-container';
        const container = document.getElementById(containerId);
        if (!container) return;

        if (category === 'inventori' && (reportType === 'stok-tanggal' || reportType === 'peringatan-stok')) {
            container.innerHTML = emptyNotice('Memuat data stok dari server...');
            try {
                const all = await apiGet('/api/product-stocks?per_page=1000');
                if (!all.length) {
                    container.innerHTML = emptyNotice('Belum ada data stok.');
                    return;
                }
                // Peringatan: hanya stok yang sudah mencapai Stok Minimum produknya, paling sedikit di atas.
                const alertOnly = reportType === 'peringatan-stok';
                const minimum = (s) => Number(s.product?.minimum_stock ?? 0);
                const stocks = alertOnly
                    ? all.filter(s => Number(s.quantity ?? 0) <= minimum(s)).sort((a, b) => Number(a.quantity) - Number(b.quantity))
                    : all;
                if (!stocks.length) {
                    container.innerHTML = emptyNotice('Semua stok masih di atas batas minimum.');
                    return;
                }
                container.innerHTML = `
                    <table class="w-full min-w-[640px] text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-cream-dark font-bold text-zinc-500 bg-cream/40">
                                <th class="py-2.5 px-3">SKU</th>
                                <th class="py-2.5 px-3">Nama Produk</th>
                                <th class="py-2.5 px-3">Gudang</th>
                                <th class="py-2.5 px-3 text-center">Stok Aktual</th>
                                ${alertOnly ? '<th class="py-2.5 px-3 text-center">Stok Minimum</th>' : ''}
                            </tr>
                        </thead>
                        <tbody>
                            ${stocks.map(s => `
                                <tr class="border-b border-cream/50">
                                    <td class="py-2 px-3 font-mono">${escRep(s.product?.sku || '-')}</td>
                                    <td class="py-2 px-3 font-bold">${escRep(s.product?.name || s.product_id)}</td>
                                    <td class="py-2 px-3">${escRep(s.warehouse?.name || s.warehouse_id)}</td>
                                    <td class="py-2 px-3 text-center font-bold">${escRep(s.quantity ?? 0)}</td>
                                    ${alertOnly ? `<td class="py-2 px-3 text-center">${escRep(minimum(s))}</td>` : ''}
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>`;
            } catch (e) {
                container.innerHTML = emptyNotice(`Gagal memuat data stok (${e.message}).`);
            }
            return;
        }

        if (category === 'inventori' && (reportType === 'pergerakan-stok' || reportType === 'stok-masuk' || reportType === 'stok-keluar')) {
            container.innerHTML = emptyNotice('Memuat data mutasi stok dari server...');
            try {
                const mutations = await apiGet('/api/stock-mutations' + ({ 'stok-masuk': '?type=incoming', 'stok-keluar': '?type=outgoing' }[reportType] || ''));
                if (!mutations.length) {
                    container.innerHTML = emptyNotice('Belum ada data mutasi stok.');
                    return;
                }
                container.innerHTML = `
                    <table class="w-full min-w-[640px] text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-cream-dark font-bold text-zinc-500 bg-cream/40">
                                <th class="py-2.5 px-3">Waktu</th>
                                <th class="py-2.5 px-3">Referensi</th>
                                <th class="py-2.5 px-3 text-center">Qty</th>
                                <th class="py-2.5 px-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${mutations.map(m => `
                                <tr class="border-b border-cream/50">
                                    <td class="py-2 px-3">${escRep((m.created_at || '-').slice(0, 16).replace('T', ' '))}</td>
                                    <td class="py-2 px-3 font-mono">${escRep(m.reference_number || m.reference_type || '-')}</td>
                                    <td class="py-2 px-3 text-center font-bold">${escRep(m.quantity ?? 0)}</td>
                                    <td class="py-2 px-3">${escRep(m.notes || '-')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>`;
            } catch (e) {
                container.innerHTML = emptyNotice(`Gagal memuat mutasi stok (${e.message}).`);
            }
            return;
        }

        if (category === 'pembelian') {
            container.innerHTML = emptyNotice('Memuat data pembelian dari server...');
            try {
                const purchases = await apiGet('/api/purchases?per_page=100');
                if (!purchases.length) {
                    container.innerHTML = emptyNotice('Belum ada data pembelian.');
                    return;
                }
                container.innerHTML = `
                    <table class="w-full min-w-[640px] text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-cream-dark font-bold text-zinc-500 bg-cream/40">
                                <th class="py-2.5 px-3">No. Faktur</th>
                                <th class="py-2.5 px-3">Supplier</th>
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${purchases.map(p => `
                                <tr class="border-b border-cream/50">
                                    <td class="py-2.5 px-3 font-mono font-bold">${escRep(p.invoice_number)}</td>
                                    <td class="py-2.5 px-3 font-semibold">${escRep(p.supplier?.name || '-')}</td>
                                    <td class="py-2.5 px-3">${escRep((p.purchase_date || '-').slice(0, 10))}</td>
                                    <td class="py-2.5 px-3">${escRep(window.purchaseStatusLabel(p.status))}</td>
                                    <td class="py-2.5 px-3 text-right font-bold">Rp ${Number(p.total || 0).toLocaleString('id-ID')}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>`;
            } catch (e) {
                container.innerHTML = emptyNotice(`Gagal memuat data pembelian (${e.message}).`);
            }
            return;
        }

        container.innerHTML = emptyNotice('Laporan ini belum tersedia.');
    }

    function pageInit() {
        if (hasPermission('sales.index')) switchLaporanSubTab('laporan-penjualan', 'riwayat');
        else switchLaporanSubTab('laporan-inventori', 'stok-tanggal');
    }
</script>
@endpush
