@extends('layouts.app')

@section('content')
<!-- SECTION 2: MASTER DATA - PRODUK -->
<div id="section-master-produk" class="space-y-6" data-permission="products.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Data Produk & SKU</h2>
            <p class="text-fg-subtle text-sm mt-0.5">Kelola barang dagangan, barcode, satuan, dan skema harga dasar.</p>
        </div>
        <a href="{{ route('master.produk.create') }}" class="bg-accent hover:bg-accent-hover text-fg font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2 shadow-sm transition-all hover:scale-105 active:scale-95 w-fit" data-permission="products.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Produk Baru
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl border border-line flex flex-wrap gap-4 items-center justify-between">
        <div class="flex items-center gap-3 w-full md:w-auto">
            <div class="relative w-72">
                <i data-lucide="search" class="w-4 h-4 text-fg-faint absolute left-3 top-3"></i>
                <input type="text" id="prod-search-input" onkeyup="filterProducts()" placeholder="Cari SKU, Barcode, atau nama produk..." class="bg-canvas border border-line text-xs rounded-xl pl-9 pr-4 py-2.5 w-full focus:outline-none focus:ring-1 focus:ring-accent-ring focus:bg-white transition-all">
            </div>
            <select id="prod-filter-category" onchange="filterProducts()" class="bg-canvas border border-line text-xs rounded-xl px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-accent-ring focus:bg-white transition-all">
                <option value="">Semua Kategori</option>
            </select>
        </div>
        <div class="flex items-center gap-2 text-xs font-semibold text-fg-subtle">
            Total Produk: <span class="text-fg font-bold" id="master-prod-total-count">0</span>
        </div>
    </div>

    <!-- Products Table -->
    <div class="bg-white border border-line rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-line text-xs text-fg-subtle uppercase font-bold bg-canvas/40">
                        <th class="py-4 px-6">Info Produk</th>
                        <th class="py-4 px-6">SKU / Barcode</th>
                        <th class="py-4 px-6">Kategori / Brand</th>
                        <th class="py-4 px-6">Volume & Satuan</th>
                        <th class="py-4 px-6">Harga Modal</th>
                        <th class="py-4 px-6">Harga Jual Retail / Grosir</th>
                        <th class="py-4 px-6">Status</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-xs divide-y divide-line" id="master-produk-table-body">
                    <!-- Loaded dynamically -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function filterProducts() {
        let q = document.getElementById('prod-search-input').value.toLowerCase();
        let cat = document.getElementById('prod-filter-category').value.toLowerCase();
        let rows = document.querySelectorAll('#master-produk-table-body tr');

        rows.forEach(row => {
            if (row.cells.length < 3) return;
            let info = row.cells[0].innerText.toLowerCase();
            let sku = row.cells[1].innerText.toLowerCase();
            let category = row.cells[2].innerText.trim().toLowerCase();

            let matchesSearch = info.includes(q) || sku.includes(q);
            let matchesCategory = cat === '' || category === cat;

            row.style.display = (matchesSearch && matchesCategory) ? '' : 'none';
        });
    }
</script>
@endpush
