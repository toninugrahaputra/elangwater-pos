@extends('layouts.app')

@section('content')
<!-- SECTION 2: MASTER DATA - PRODUK -->
<div id="section-master-produk" class="space-y-6" data-permission="products.index">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">Data Produk & SKU</h2>
            <p class="text-zinc-500 text-sm mt-0.5">Kelola barang dagangan, barcode, satuan, dan skema harga dasar.</p>
        </div>
        <button onclick="openAddProductModal()" class="bg-primary hover:bg-primary-dark text-zinc-900 font-bold px-4 py-2 rounded-xl text-sm flex items-center gap-2 shadow-sm transition-all hover:scale-105 active:scale-95" data-permission="products.create">
            <i data-lucide="plus" class="w-4 h-4"></i> Tambah Produk Baru
        </button>
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl border border-cream-dark flex flex-wrap gap-4 items-center justify-between">
        <div class="flex items-center gap-3 w-full md:w-auto">
            <div class="relative w-72">
                <i data-lucide="search" class="w-4 h-4 text-zinc-400 absolute left-3 top-3"></i>
                <input type="text" id="prod-search-input" onkeyup="filterProducts()" placeholder="Cari SKU, Barcode, atau nama produk..." class="bg-cream border border-cream-dark text-xs rounded-xl pl-9 pr-4 py-2.5 w-full focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
            </div>
            <select id="prod-filter-category" onchange="filterProducts()" class="bg-cream border border-cream-dark text-xs rounded-xl px-3 py-2.5 focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white transition-all">
                <option value="">Semua Kategori</option>
            </select>
        </div>
        <div class="flex items-center gap-2 text-xs font-semibold text-zinc-500">
            Total Produk: <span class="text-zinc-900 font-bold" id="master-prod-total-count">0</span>
        </div>
    </div>

    <!-- Products Table -->
    <div class="bg-white border border-cream-dark rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left border-collapse">
                <thead>
                    <tr class="border-b border-cream-dark text-xs text-zinc-500 uppercase font-bold bg-cream/40">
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
                <tbody class="text-xs divide-y divide-cream-dark" id="master-produk-table-body">
                    <!-- Loaded dynamically -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openAddProductModal() {
        const modal = document.getElementById('add-product-modal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeAddProductModal() {
        const modal = document.getElementById('add-product-modal');
        if (modal) modal.classList.add('hidden');
    }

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
