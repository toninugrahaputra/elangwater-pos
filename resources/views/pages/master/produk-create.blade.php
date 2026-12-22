@extends('layouts.app')

@section('content')
@php($isEdit = isset($productId))
<div class="page-form-shell w-full max-w-6xl mx-auto space-y-6" data-product-form data-permission="{{ $isEdit ? 'products.edit' : 'products.create' }}">
    <header class="space-y-3">
        <a href="{{ route('master.produk') }}" class="back-link">
            <i data-lucide="arrow-left" class="w-4 h-4 shrink-0 rtl:rotate-180"></i>
            <span>Kembali ke Daftar Produk</span>
        </a>
        <div class="space-y-1">
            <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900">{{ $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' }}</h2>
            <p class="text-zinc-500 text-sm">{{ $isEdit ? 'Perbarui informasi produk, harga, status, atau gambar produk.' : 'Lengkapi identitas produk, kategori, satuan, harga beli/jual, dan gambar produk.' }}</p>
        </div>
    </header>

    <form id="new-product-form" onsubmit="saveProduct(event)" data-edit-id="{{ $productId ?? '' }}" data-redirect="{{ route('master.produk') }}" class="space-y-6" novalidate>
        <p id="new-product-error" class="hidden field-summary-error" role="alert"></p>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Main Fields Column -->
            <div class="lg:col-span-8 space-y-6 min-w-0">
                <!-- Informasi Dasar -->
                <section class="surface-card p-6 sm:p-7 space-y-6">
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-zinc-900">Informasi Dasar</h3>
                        <p class="text-xs text-zinc-500">Nama produk dan kode identifikasi unik untuk pencarian dan kasir.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5">
                        <div class="field sm:col-span-2">
                            <label class="field-label" for="new-prod-name">Nama Produk <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="text" id="new-prod-name" name="name" maxlength="255" required placeholder="Contoh: Elang Water Galon 19L" class="field-input">
                            <p id="new-prod-name-error" data-error-for="name" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-sku">SKU <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="text" id="new-prod-sku" name="sku" maxlength="50" required placeholder="ELG-XXX-XXX" class="field-input font-mono">
                            <p id="new-prod-sku-error" data-error-for="sku" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-barcode">Barcode</label>
                            <input type="text" id="new-prod-barcode" name="barcode" maxlength="50" placeholder="Opsional" class="field-input font-mono">
                            <p id="new-prod-barcode-error" data-error-for="barcode" class="field-error hidden"></p>
                        </div>
                    </div>
                </section>

                <!-- Kategori & Satuan -->
                <section class="surface-card p-6 sm:p-7 space-y-6">
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-zinc-900">Kategori &amp; Satuan</h3>
                        <p class="text-xs text-zinc-500">Kelompokkan produk agar mudah difilter di katalog dan laporan.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5">
                        <div class="field">
                            <label class="field-label" for="new-prod-cat">Kategori <span class="text-red-500" aria-hidden="true">*</span></label>
                            <select id="new-prod-cat" name="category_id" data-category-select required class="field-input">
                                <option value="">Pilih Kategori</option>
                            </select>
                            <p id="new-prod-cat-error" data-error-for="category_id" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-brand">Brand <span class="text-red-500" aria-hidden="true">*</span></label>
                            <select id="new-prod-brand" name="brand_id" data-brand-select required class="field-input">
                                <option value="">Pilih Brand</option>
                            </select>
                            <p id="new-prod-brand-error" data-error-for="brand_id" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-unit">Satuan <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="text" id="new-prod-unit" name="unit" list="new-prod-unit-list" maxlength="50" required placeholder="Galon, Box, Pcs" aria-describedby="new-prod-unit-hint" data-base-describedby="new-prod-unit-hint" class="field-input">
                            <datalist id="new-prod-unit-list"></datalist>
                            <p id="new-prod-unit-hint" class="field-hint">Pilih dari saran atau ketik satuan baru.</p>
                            <p id="new-prod-unit-error" data-error-for="unit" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-vol">Volume</label>
                            <input type="number" id="new-prod-vol" name="volume" min="0" step="0.01" placeholder="Contoh: 19 atau 600" class="field-input text-end tabular-nums">
                            <p id="new-prod-vol-error" data-error-for="volume" class="field-error hidden"></p>
                        </div>
                    </div>
                </section>

                <!-- Harga & Stok -->
                <section class="surface-card p-6 sm:p-7 space-y-6">
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-zinc-900">Harga &amp; Stok</h3>
                        <p class="text-xs text-zinc-500">Atur harga beli, skema harga jual, dan ambang peringatan stok menipis.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5">
                        <div class="field">
                            <label class="field-label" for="new-prod-modal">Harga Beli / Modal <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="number" id="new-prod-modal" name="purchase_price" min="0" step="0.01" required placeholder="0" class="field-input text-end tabular-nums">
                            <p id="new-prod-modal-error" data-error-for="purchase_price" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-retail">Harga Jual Retail <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="number" id="new-prod-retail" name="retail_price" min="0" step="0.01" required placeholder="0" class="field-input text-end tabular-nums">
                            <p id="new-prod-retail-error" data-error-for="retail_price" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-wholesale">Harga Jual Grosir <span class="text-red-500" aria-hidden="true">*</span></label>
                            <input type="number" id="new-prod-wholesale" name="wholesale_price" min="0" step="0.01" required placeholder="0" class="field-input text-end tabular-nums">
                            <p id="new-prod-wholesale-error" data-error-for="wholesale_price" class="field-error hidden"></p>
                        </div>
                        <div class="field">
                            <label class="field-label" for="new-prod-agency">Harga Agen</label>
                            <input type="number" id="new-prod-agency" name="agency_price" min="0" step="0.01" placeholder="Opsional" class="field-input text-end tabular-nums">
                            <p id="new-prod-agency-error" data-error-for="agency_price" class="field-error hidden"></p>
                        </div>
                        <div class="field sm:col-span-2 sm:max-w-[calc(50%-0.625rem)]">
                            <label class="field-label" for="new-prod-min-stock">Stok Minimum</label>
                            <input type="number" id="new-prod-min-stock" name="minimum_stock" min="0" step="1" value="0" aria-describedby="new-prod-min-stock-hint" data-base-describedby="new-prod-min-stock-hint" class="field-input text-end tabular-nums">
                            <p id="new-prod-min-stock-hint" class="field-hint">Sistem memberi peringatan saat stok mencapai angka ini.</p>
                            <p id="new-prod-min-stock-error" data-error-for="minimum_stock" class="field-error hidden"></p>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Side Media & Status Column -->
            <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-6 min-w-0">
                <!-- Gambar Produk -->
                <section class="surface-card p-6 space-y-5">
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-zinc-900" id="new-prod-image-label">Gambar Produk</h3>
                        <p class="text-xs text-zinc-500">Opsional. JPG, PNG, atau WebP. Foto besar dikecilkan otomatis.</p>
                    </div>
                    <div class="space-y-4" role="group" aria-labelledby="new-prod-image-label">
                        <div class="aspect-square w-full max-w-56 mx-auto rounded-xl bg-cream overflow-hidden flex items-center justify-center text-zinc-400 media-outline">
                            <img id="new-prod-image-preview" alt="Pratinjau gambar produk" class="w-full h-full object-contain bg-white" hidden>
                            <span id="new-prod-image-placeholder" class="flex flex-col items-center gap-2">
                                <i data-lucide="image" class="w-8 h-8"></i>
                                <span class="text-xs font-medium text-zinc-500">Belum ada gambar</span>
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" id="new-prod-image-pick" class="btn btn-secondary flex-1">Pilih Gambar</button>
                            <button type="button" id="new-prod-image-remove" class="btn btn-ghost-danger" hidden>Hapus Gambar</button>
                        </div>
                    </div>
                    <input type="file" id="new-prod-image" accept="image/jpeg,image/png,image/webp" class="hidden" tabindex="-1" aria-hidden="true">
                    <p id="new-prod-image-error" data-error-for="image" class="field-error hidden"></p>
                </section>

                <!-- Status -->
                <section class="surface-card p-6 space-y-5">
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-zinc-900">Status Produk</h3>
                        <p class="text-xs text-zinc-500">Produk tidak aktif disembunyikan dari transaksi baru di POS.</p>
                    </div>
                    <div class="field">
                        <label class="field-label" for="new-prod-status">Ketersediaan</label>
                        <select id="new-prod-status" name="status" class="field-input">
                            <option value="active">Aktif</option>
                            <option value="inactive">Tidak Aktif</option>
                        </select>
                        <p id="new-prod-status-error" data-error-for="status" class="field-error hidden"></p>
                    </div>
                </section>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="surface-card form-actions-bar px-6 py-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-zinc-500 text-center sm:text-start">Kolom bertanda <span class="text-red-500 font-bold" aria-hidden="true">*</span> wajib diisi.</p>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-3">
                <a href="{{ route('master.produk') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" id="new-product-submit" class="btn btn-primary btn-icon-start">
                    <i data-lucide="save" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Produk Baru' }}</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
