@extends('layouts.app')

@section('content')
<!-- SECTION 7: POS / KASIR LIVE VIEW -->
<div id="section-pos" class="lg:h-full flex flex-col gap-6 min-h-0" data-permission="pos.access">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between shrink-0">
        <div>
            <h2 class="text-2xl font-extrabold tracking-tight">POS Kasir Kas-Air</h2>
            <p data-pos-subtitle class="text-zinc-500 text-sm mt-0.5">Transaksi cepat, cari produk, hold bill, dan cetak struk penjualan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" id="pos-fullscreen" class="bg-white border border-cream-dark text-zinc-700 font-bold px-4 py-3 rounded-xl hover:bg-cream-dark transition-colors">
                <span data-when="normal"><span class="flex items-center gap-2"><i data-lucide="maximize" class="w-4 h-4"></i> Layar Penuh</span></span>
                <span data-when="full" hidden><span class="flex items-center gap-2"><i data-lucide="minimize" class="w-4 h-4"></i> Kembali Normal</span></span>
            </button>
            <!-- Hold & Resume Bill Button -->
            <button onclick="openHoldBillsModal()" class="bg-white border border-cream-dark text-zinc-700 font-bold px-4 py-3 rounded-xl flex items-center gap-2 hover:bg-cream-dark transition-colors">
                <i data-lucide="archive" class="w-4 h-4"></i>
                Hold Bills (<span id="hold-bills-count">0</span>)
            </button>
        </div>
    </div>

    <!-- Main POS Workstation Grid -->
    <div class="lg:flex-1 lg:min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left: Products Catalog (2 Columns width on lg) -->
        <div class="lg:col-span-2 flex flex-col gap-6 bg-white border border-cream-dark p-6 rounded-2xl shadow hover:shadow-lg transition-shadow lg:min-h-0">
            <!-- Catalog controls -->
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between shrink-0">
                <!-- Search -->
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-5 h-5 text-zinc-400 absolute left-4 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="pos-search-input" oninput="filterPOSCatalog()" placeholder="Ketik nama produk atau scan barcode..." class="bg-cream border border-cream-dark text-base rounded-3xl pl-10 pr-4 py-3.5 w-full min-w-0 focus:outline-none focus:ring-2 focus:ring-primary focus:bg-white transition-all">
                </div>
                <!-- Barcode scan simulation button -->
                <button onclick="simulateBarcodeScan()" class="bg-primary-light text-primary-dark border border-primary font-semibold px-5 py-3.5 rounded-3xl flex items-center justify-center gap-2 hover:bg-primary transition-colors whitespace-nowrap">
                    <i data-lucide="qr-code" class="w-5 h-5"></i> Scan
                </button>
            </div>

            <!-- Category Filter Bubbles -->
            <div class="flex sm:flex-wrap gap-2 overflow-x-auto shrink-0 pb-3 border-b border-cream-dark" id="pos-category-filters" role="group" aria-label="Filter kategori">
                <button type="button" class="pos-chip" aria-pressed="true" data-category="">Semua</button>
            </div>
            <p id="pos-no-result" class="py-10 text-center text-sm text-zinc-500" role="status" hidden>Tidak ada produk yang cocok. Coba kata kunci atau kategori lain.</p>

            <!-- Catalog Grid -->
            <div class="lg:flex-1 lg:overflow-y-auto lg:min-h-0 grid content-start grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 p-2" id="pos-catalog-grid" data-wholesale="{{ json_encode(app(\App\Services\WholesaleService::class)->rule()) }}" data-warehouse-code="{{ config('pos.warehouse_code') }}">
                <!-- dynamically populated with premium product cards -->
            </div>
        </div>

        <!-- Right: Active Cart & Billing Checkout (1 Column) -->
        <div class="bg-white border border-cream-dark rounded-2xl flex flex-col justify-between overflow-hidden shadow hover:shadow-lg transition-shadow lg:h-full lg:min-h-0">
            <!-- Cart Header & Customer Selector -->
            <div class="p-4 border-b border-cream-dark shrink-0 space-y-3">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-bold text-sm flex items-center gap-2">
                        <i data-lucide="shopping-cart" class="w-5 h-5 text-primary-dark"></i> Detail Belanja
                    </span>
                    <button onclick="clearPOSCart()" class="text-sm text-red-500 hover:underline transition-colors">Hapus Semua</button>
                </div>

                <!-- Customer Selection -->
                <div>
                    <label for="pos-customer-search" class="text-[10px] font-bold text-zinc-400 block mb-1.5">Pelanggan</label>
                    <div class="relative">
                        <input type="text" id="pos-customer-search" role="combobox" aria-expanded="false" aria-controls="pos-customer-list" aria-autocomplete="list" autocomplete="off" placeholder="Pelanggan Umum, ketik untuk mencari" class="bg-cream border border-cream-dark text-sm rounded-3xl pl-4 pr-16 py-2.5 w-full font-bold placeholder:font-medium placeholder:text-zinc-500 focus:outline-none focus:ring-2 focus:ring-primary focus:bg-white">
                        <button type="button" id="pos-customer-clear" hidden class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-bold text-red-600 hover:underline">Hapus</button>
                        <ul id="pos-customer-list" role="listbox" aria-label="Pelanggan" hidden class="absolute z-20 left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white border border-cream-dark rounded-2xl shadow-lg py-1"></ul>
                    </div>
                    <p id="pos-customer-info" hidden class="text-xs text-zinc-500 mt-1.5 truncate"></p>
                </div>
            </div>

            <!-- Cart Items List -->
            <div class="lg:flex-1 lg:overflow-y-auto lg:min-h-0 p-4 space-y-3 bg-cream/10" id="pos-cart-items">
                <!-- cart items list loaded here -->
            </div>

            <!-- Pricing Summary, Discounts, Hold Bill & Checkout -->
            <div class="p-4 border-t border-cream-dark bg-white shrink-0 space-y-4">
                <!-- Diskon Item / Transaksi -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="bg-cream/40 p-3 rounded-2xl border border-cream-dark">
                        <span class="text-[10px] font-bold text-zinc-400 block uppercase mb-1">Diskon Transaksi</span>
                        <div class="flex items-center gap-1.5 mt-1">
                            <span class="text-xs font-bold text-zinc-600">%</span>
                            <input type="number" id="pos-discount-input" step="0.01" oninput="recalculatePOSCartTotal()" value="0" min="0" max="100" class="bg-transparent border-none p-0 text-sm font-bold w-full focus:outline-none">
                        </div>
                    </div>
                    <div class="bg-cream/40 p-3 rounded-2xl border border-cream-dark flex flex-col justify-center items-start">
                        <span class="text-[10px] font-bold text-zinc-400 block uppercase mb-1">Metode Default</span>
                        <span class="text-sm font-bold text-zinc-800 mt-1">Tunai / Cash</span>
                    </div>
                </div>

                <!-- Final Total -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between text-sm text-zinc-500">
                        <span>Subtotal</span>
                        <span id="pos-cart-subtotal">Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between text-sm text-zinc-500">
                        <span>Diskon Transaksi</span>
                        <span id="pos-cart-discount-value" class="text-red-500">- Rp 0</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-dashed border-cream-dark pt-3">
                        <span class="font-extrabold text-sm">TOTAL AKHIR</span>
                        <span class="font-black text-base text-zinc-900" id="pos-cart-total-display">Rp 0</span>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="grid grid-cols-1 gap-2 pt-2 sm:grid-cols-3">
                    <!-- Hold bill -->
                    <button onclick="holdActiveBill()" class="bg-cream-dark hover:bg-zinc-200 text-zinc-800 font-bold py-3 rounded-2xl transition-all active:scale-95 flex items-center justify-center gap-2 text-xs">
                        <i data-lucide="archive" class="w-4 h-4"></i>
                        <span>Hold Bill</span>
                    </button>
                    <!-- Checkout / Pembayaran -->
                    <button onclick="openPaymentModal()" class="sm:col-span-2 bg-primary hover:bg-primary-dark text-zinc-900 font-black text-sm py-3 rounded-2xl shadow-md transition-all active:scale-95 flex items-center justify-center gap-2 border border-primary-dark/20" data-permission="pos.checkout">
                        <i data-lucide="credit-card" class="w-4 h-4 text-zinc-950"></i>
                        <span>BAYAR SEKARANG</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // POS PAGE SPECIFIC SCRIPTS
    let holdBills = [];

    async function simulateBarcodeScan() {
        const result = await Dialog.form({
            title: 'Scan Barcode',
            description: 'Masukkan atau pindai kode barcode produk.',
            submitLabel: 'Cari',
            fields: [
                { name: 'barcode', label: 'Kode Barcode', type: 'text', required: true, placeholder: 'Masukkan kode barcode' },
            ],
        });
        if (!result) return;
        try {
            const response = await fetch(`/api/products/barcode/${encodeURIComponent(result.barcode)}`, {
                credentials: 'include',
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                toast.warning(`Produk dengan barcode "${result.barcode}" tidak ditemukan.`, 'Tidak ditemukan');
                return;
            }
            const json = await response.json();
            const product = json.data || json;
            if (product && product.id) {
                addToPOSCart(product.id);
                toast.success(`${product.name} ditambahkan ke keranjang.`, 'Barcode ditemukan');
            }
        } catch (err) {
            toast.error(err.message);
        }
    }

    function holdActiveBill() {
        if (posCart.length === 0) {
            toast.warning('Tambahkan item ke keranjang sebelum menangguhkan transaksi.', 'Keranjang Kosong');
            return;
        }
        const customer = window.posCustomer.get();
        holdBills.push({
            id: Date.now(),
            customer,
            cart: [...posCart],
            date: new Date().toLocaleTimeString()
        });
        clearPOSCart();
        document.getElementById('hold-bills-count').innerText = holdBills.length;
        toast.success('Transaksi berhasil disimpan sementara.', 'Bill Ditangguhkan');
    }

    function openHoldBillsModal() {
        if (holdBills.length === 0) {
            toast.info('Belum ada struk transaksi yang ditangguhkan.', 'Tidak ada Hold Bills');
            return;
        }

        const escHtml = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        let listHTML = holdBills.map((hb) => `
            <div class="flex items-center justify-between gap-3 py-3 border-b border-cream-dark last:border-b-0 text-sm">
                <div class="min-w-0">
                    <p class="font-bold text-zinc-900 truncate">Customer: ${escHtml(hb.customer?.name ?? 'Pelanggan Umum')}</p>
                    <p class="text-xs text-zinc-500">Jam: ${escHtml(hb.date)} (${hb.cart.length} item)</p>
                </div>
                <button type="button" onclick="resumeBill(${hb.id})" class="btn btn-primary shrink-0">Buka</button>
            </div>
        `).join('');

        Dialog.show({
            title: 'Daftar Hold Bills',
            html: `<div class="divide-y divide-cream-dark">${listHTML}</div>`,
        });
    }

    function resumeBill(id) {
        let bill = holdBills.find(hb => hb.id === id);
        if (bill) {
            posCart = bill.cart;
            window.posCustomer.set(bill.customer);
            holdBills = holdBills.filter(hb => hb.id !== id);
            document.getElementById('hold-bills-count').innerText = holdBills.length;
            recalculatePOSCartTotal();
            renderPOSCart();
            Dialog.close();
        }
    }

    function pageInit() {
        // Katalog dan dropdown pelanggan dirender app.js setelah data API tiba
        // (renderAllComponents). Di sini cukup keranjang, yang tidak butuh data.
        renderPOSCart();
    }
</script>
@endpush
