<div id="mobile-sidebar-overlay" class="fixed inset-0 bg-black/40 hidden z-10 md:hidden" onclick="closeMobileSidebar()"></div>

<!-- Sidebar Navigation -->
<aside id="main-sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-line flex flex-col overflow-hidden transform -translate-x-full transition-transform duration-300 md:static md:translate-x-0 md:w-64 md:h-full shrink-0" aria-label="Menu samping">
    <!-- Brand -->
    <div data-sidebar-brand class="h-16 shrink-0 flex items-center gap-3 px-4 border-b border-line" title="Elang Water POS &amp; ERP, Sistem Informasi Penjualan &amp; Distribusi Air">
        <img src="{{ asset('brand/logo.png') }}" alt="" width="40" height="40" class="w-10 h-10 rounded-xl shadow-sm shrink-0">
        <div data-sidebar-brand-text class="min-w-0">
            <p class="font-bold text-base leading-tight tracking-tight truncate">Elang Water</p>
            <p class="text-xs text-fg-subtle font-medium truncate">POS &amp; ERP</p>
        </div>
    </div>

    <!-- Navigation Items -->
    <nav class="p-4 space-y-1.5 flex-1 min-h-0 overflow-y-auto" id="main-navigation" aria-label="Navigasi utama">
        <p data-nav-section class="text-[10px] font-bold text-fg-subtle uppercase tracking-wider px-3 mb-2">Utama</p>

        <!-- Dashboard -->
        <a data-nav-item href="{{ route('dashboard') }}" {!! request()->routeIs('dashboard') ? 'aria-current="page"' : '' !!} id="nav-dashboard" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('dashboard') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="reports.view">
            <span class="flex items-center gap-3">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                <span data-nav-label>Dashboard</span>
            </span>
        </a>

        <!-- POS -->
        <a data-nav-item href="{{ route('pos') }}" {!! request()->routeIs('pos') ? 'aria-current="page"' : '' !!} id="nav-pos" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('pos') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="pos.access">
            <span class="flex items-center gap-3">
                <i data-lucide="shopping-cart" class="w-4 h-4 text-accent-text"></i>
                <span data-nav-label class="font-bold">POS / Kasir</span>
            </span>
            <span data-nav-badge class="inline-flex items-center gap-1 px-2 py-0.5 text-xs bg-danger-soft text-danger-text rounded font-bold">Live</span>
        </a>

        <p data-nav-section class="text-[10px] font-bold text-fg-subtle uppercase tracking-wider px-3 pt-4 mb-2">Manajemen Data</p>

        <!-- Master Data Menu -->
        {{-- Data acuan (harga, kategori, brand, satuan) hanya untuk role yang bisa mengubahnya; "a|b" = salah satu izin cukup. --}}
        <div data-nav-group>
            <button data-nav-item data-nav-group-btn onclick="toggleSubmenu('submenu-master')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('master.*') ? 'bg-canvas text-fg font-bold' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="master-data.view">
                <span class="flex items-center gap-3">
                    <i data-lucide="database" class="w-4 h-4"></i>
                    <span data-nav-label>Master Data</span>
                </span>
                <i data-lucide="chevron-down" data-nav-chevron id="arrow-master" class="w-4 h-4 transition-transform duration-200" style="{{ request()->routeIs('master.*') ? 'transform: rotate(180deg);' : '' }}"></i>
            </button>
            <div id="submenu-master" data-nav-submenu class="{{ request()->routeIs('master.*') ? '' : 'hidden' }} pl-8 pr-2 py-1 space-y-1">
                <a href="{{ route('master.produk') }}" {!! request()->routeIs('master.produk*') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('master.produk*') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="master-data.view">Produk (SKU/Barcode)</a>
                <a href="{{ route('master.harga') }}" {!! request()->routeIs('master.harga') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('master.harga') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="products.edit">Skema Harga</a>
                <a href="{{ route('master.kategori') }}" {!! request()->routeIs('master.kategori') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('master.kategori') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="categories.create|categories.edit|categories.delete">Kategori</a>
                <a href="{{ route('master.brand') }}" {!! request()->routeIs('master.brand') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('master.brand') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="brands.create|brands.edit|brands.delete">Brand</a>
                <a href="{{ route('master.satuan') }}" {!! request()->routeIs('master.satuan') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('master.satuan') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="units.create|units.edit|units.delete">Satuan</a>
            </div>
        </div>

        <!-- Inventori Menu -->
        <div data-nav-group>
            <button data-nav-item data-nav-group-btn onclick="toggleSubmenu('submenu-inventori')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('inventori.*') ? 'bg-canvas text-fg font-bold' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="product-stocks.index">
                <span class="flex items-center gap-3">
                    <i data-lucide="package" class="w-4 h-4"></i>
                    <span data-nav-label>Inventori / Stok</span>
                </span>
                <i data-lucide="chevron-down" data-nav-chevron id="arrow-inventori" class="w-4 h-4 transition-transform duration-200" style="{{ request()->routeIs('inventori.*') ? 'transform: rotate(180deg);' : '' }}"></i>
            </button>
            <div id="submenu-inventori" data-nav-submenu class="{{ request()->routeIs('inventori.*') ? '' : 'hidden' }} pl-8 pr-2 py-1 space-y-1">
                <a href="{{ route('inventori.gudang') }}" {!! request()->routeIs('inventori.gudang') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.gudang') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="master-data.view">Multi Gudang</a>
                <a href="{{ route('inventori.stok') }}" {!! request()->routeIs('inventori.stok') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.stok') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="product-stocks.index">Stok Real Time</a>
                <a href="{{ route('inventori.masuk') }}" {!! request()->routeIs('inventori.masuk') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.masuk') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="stock-mutations.index">Barang Masuk</a>
                <a href="{{ route('inventori.keluar') }}" {!! request()->routeIs('inventori.keluar') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.keluar') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="stock-mutations.index">Barang Keluar</a>
                <a href="{{ route('inventori.transfer') }}" {!! request()->routeIs('inventori.transfer') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.transfer') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="transfers.index">Transfer Gudang</a>
                <a href="{{ route('inventori.opname') }}" {!! request()->routeIs('inventori.opname') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.opname') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="stock-mutations.create">Stock Opname</a>
                <a href="{{ route('inventori.kartu-stok') }}" {!! request()->routeIs('inventori.kartu-stok') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('inventori.kartu-stok') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="stock-mutations.index">Kartu Stok</a>
            </div>
        </div>

        <!-- Pelanggan Menu -->
        <a data-nav-item href="{{ route('pelanggan') }}" {!! request()->routeIs('pelanggan') ? 'aria-current="page"' : '' !!} id="nav-pelanggan" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('pelanggan') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="customers.index">
            <span class="flex items-center gap-3">
                <i data-lucide="users" class="w-4 h-4"></i>
                <span data-nav-label>Pelanggan</span>
            </span>
        </a>

        <!-- Supplier Menu -->
        <a data-nav-item href="{{ route('supplier') }}" {!! request()->routeIs('supplier') ? 'aria-current="page"' : '' !!} id="nav-supplier" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('supplier') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="suppliers.index">
            <span class="flex items-center gap-3">
                <i data-lucide="truck" class="w-4 h-4"></i>
                <span data-nav-label>Supplier</span>
            </span>
        </a>

        <!-- Pembelian Menu -->
        <div data-nav-group>
            <button data-nav-item data-nav-group-btn onclick="toggleSubmenu('submenu-pembelian')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('pembelian.*') ? 'bg-canvas text-fg font-bold' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="purchases.index">
                <span class="flex items-center gap-3">
                    <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                    <span data-nav-label>Pembelian (PO)</span>
                </span>
                <i data-lucide="chevron-down" data-nav-chevron id="arrow-pembelian" class="w-4 h-4 transition-transform duration-200" style="{{ request()->routeIs('pembelian.*') ? 'transform: rotate(180deg);' : '' }}"></i>
            </button>
            <div id="submenu-pembelian" data-nav-submenu class="{{ request()->routeIs('pembelian.*') ? '' : 'hidden' }} pl-8 pr-2 py-1 space-y-1">
                <a href="{{ route('pembelian.po') }}" {!! request()->routeIs('pembelian.po*') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('pembelian.po*') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="purchases.index">Pre-Order & Receive</a>
                <a href="{{ route('pembelian.retur') }}" {!! request()->routeIs('pembelian.retur*') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('pembelian.retur*') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="purchase-returns.index">Retur Pembelian</a>
            </div>
        </div>

        <!-- Delivery Order -->
        <a data-nav-item href="{{ route('distribusi.do') }}" {!! request()->routeIs('distribusi.do') ? 'aria-current="page"' : '' !!} id="nav-delivery" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('distribusi.do') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="sales.index">
            <span class="flex items-center gap-3">
                <i data-lucide="map-pin" class="w-4 h-4"></i>
                <span data-nav-label>Delivery Order</span>
            </span>
        </a>

        <!-- Keuangan Menu -->
        <div data-nav-group>
            <button data-nav-item data-nav-group-btn onclick="toggleSubmenu('submenu-keuangan')" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('keuangan.*') ? 'bg-canvas text-fg font-bold' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="cash-transactions.index">
                <span class="flex items-center gap-3">
                    <i data-lucide="wallet" class="w-4 h-4"></i>
                    <span data-nav-label>Keuangan / Kas</span>
                </span>
                <i data-lucide="chevron-down" data-nav-chevron id="arrow-keuangan" class="w-4 h-4 transition-transform duration-200" style="{{ request()->routeIs('keuangan.*') ? 'transform: rotate(180deg);' : '' }}"></i>
            </button>
            <div id="submenu-keuangan" data-nav-submenu class="{{ request()->routeIs('keuangan.*') ? '' : 'hidden' }} pl-8 pr-2 py-1 space-y-1">
                <a href="{{ route('keuangan.kas') }}" {!! request()->routeIs('keuangan.kas') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('keuangan.kas') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="cash-transactions.index">Kas Masuk & Keluar</a>
                <a href="{{ route('keuangan.tagihan') }}" {!! request()->routeIs('keuangan.tagihan') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('keuangan.tagihan') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="cash-transactions.index">Pembayaran Tagihan</a>
                <a href="{{ route('keuangan.hutang') }}" {!! request()->routeIs('keuangan.hutang') ? 'aria-current="page"' : '' !!} class="block px-2.5 py-1 text-xs font-medium rounded-lg {{ request()->routeIs('keuangan.hutang') ? 'text-fg font-bold bg-accent-soft' : 'text-fg-muted hover:text-fg hover:bg-canvas/40' }}" data-permission="payables.index">Pembayaran Hutang</a>
            </div>
        </div>

        <p data-nav-section class="text-[10px] font-bold text-fg-subtle uppercase tracking-wider px-3 pt-4 mb-2">Analisa & Konfigurasi</p>

        <!-- Laporan -->
        <a data-nav-item href="{{ route('laporan') }}" {!! request()->routeIs('laporan') ? 'aria-current="page"' : '' !!} id="nav-laporan" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('laporan') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="reports.analytics">
            <span class="flex items-center gap-3">
                <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                <span data-nav-label>Laporan Analitis</span>
            </span>
        </a>

        <!-- Sistem -->
        <a data-nav-item href="{{ route('sistem') }}" {!! request()->routeIs('sistem') ? 'aria-current="page"' : '' !!} id="nav-sistem" class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-all relative active:scale-95 {{ request()->routeIs('sistem') ? 'bg-accent-soft text-fg font-bold before:absolute before:inset-y-2 before:start-0 before:w-1 before:rounded-full before:bg-accent-hover' : 'text-fg-secondary hover:bg-canvas hover:text-fg' }}" data-permission="settings.view" data-role="superadmin">
            <span class="flex items-center gap-3">
                <i data-lucide="settings" class="w-4 h-4"></i>
                <span data-nav-label>Pengaturan Sistem</span>
            </span>
        </a>
    </nav>

    <!-- Bawah: info versi -->
    <div data-sidebar-footer class="shrink-0 border-t border-line bg-canvas/50 px-4 py-3 text-center">
        <p class="text-xs font-semibold text-fg-muted">Elang Water POS v1.0</p>
        <p class="text-[10px] text-fg-subtle mt-0.5">© 2026 PT Elang Air Persada</p>
    </div>
</aside>
