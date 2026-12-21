@extends('layouts.app')

@section('content')
<!-- SECTION 3.7: KARTU STOK -->
<div id="section-inv-kartustok" class="space-y-6" data-permission="product-stocks.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Kartu Stok &amp; Riwayat Mutasi</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Log pergerakan keluar-masuk setiap SKU di gudang dari server.</p>
        </div>
        <div class="flex gap-2">
            <select id="kartu-stok-sku-filter" onchange="filterKartuStok()" class="bg-white border border-cream-dark px-3 py-1.5 rounded-lg text-xs font-semibold">
                <option value="">Semua SKU Produk</option>
            </select>
            <select id="kartu-stok-gudang-filter" onchange="filterKartuStok()" data-warehouse-select class="bg-white border border-cream-dark px-3 py-1.5 rounded-lg text-xs font-semibold">
                <option value="">Semua Gudang</option>
            </select>
        </div>
    </div>
    <div class="bg-white border border-cream-dark rounded-2xl p-6 shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/50">
                        <th class="py-3 px-4">Tanggal &amp; Jam</th>
                        <th class="py-3 px-4">Gudang</th>
                        <th class="py-3 px-4">SKU / Nama Produk</th>
                        <th class="py-3 px-4">Keterangan Aktivitas</th>
                        <th class="py-3 px-4 text-center">Masuk (+)</th>
                        <th class="py-3 px-4 text-center">Keluar (-)</th>
                        <th class="py-3 px-4 text-right">Saldo Akhir</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-cream-dark" id="kartu-stok-table-body">
                    <!-- filled from /api/stock-mutations by app.js -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function filterKartuStok() {
        const sku = (document.getElementById('kartu-stok-sku-filter').value || '').toLowerCase();
        const whSel = document.getElementById('kartu-stok-gudang-filter');
        const whText = (whSel.options[whSel.selectedIndex]?.text || '').toLowerCase();
        const whVal = whSel.value;

        document.querySelectorAll('#kartu-stok-table-body tr').forEach(row => {
            if (row.cells.length < 3) return;
            const rowWh = row.cells[1].innerText.toLowerCase();
            const rowProd = row.cells[2].innerText.toLowerCase();
            const okSku = !sku || rowProd.includes(sku);
            const okWh = !whVal || rowWh.includes(whText);
            row.style.display = (okSku && okWh) ? '' : 'none';
        });
    }
</script>
@endpush
