@extends('layouts.app')

@section('content')
<div class="page-form-shell w-full max-w-6xl mx-auto space-y-6" data-purchase-create data-redirect="{{ route('pembelian.po') }}" data-permission="purchases.create">
    <header class="space-y-3">
        <a href="{{ route('pembelian.po') }}" class="back-link">
            <i data-lucide="arrow-left" class="w-4 h-4 shrink-0 rtl:rotate-180"></i>
            <span>Kembali ke Pre-Order Pembelian</span>
        </a>
        <div class="space-y-1">
            <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900">Buat Pre-Order Pembelian</h2>
            <p class="text-zinc-500 text-sm">Tambahkan satu atau beberapa barang ke dalam satu faktur pembelian supplier.</p>
        </div>
    </header>

    <form id="po-create-form" class="space-y-6" novalidate>
        <p id="po-form-error" class="hidden field-summary-error" role="alert"></p>

        <!-- Informasi Pembelian -->
        <section class="surface-card p-6 sm:p-7 space-y-6">
            <div class="space-y-1">
                <h3 class="text-base font-extrabold text-zinc-900">Informasi Pembelian</h3>
                <p class="text-xs text-zinc-500">Tentukan supplier, gudang tujuan, tanggal transaksi, dan status awal.</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-5 gap-y-5">
                <div class="field">
                    <label class="field-label" for="po-supplier">Supplier <span class="text-red-500" aria-hidden="true">*</span></label>
                    <select id="po-supplier" name="supplier_id" required class="field-input">
                        <option value="">Memuat supplier...</option>
                    </select>
                    <p id="po-supplier-error" data-error-for="supplier_id" class="field-error hidden"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="po-warehouse">Gudang Tujuan <span class="text-red-500" aria-hidden="true">*</span></label>
                    <select id="po-warehouse" name="warehouse_id" required class="field-input">
                        <option value="">Memuat gudang...</option>
                    </select>
                    <p id="po-warehouse-error" data-error-for="warehouse_id" class="field-error hidden"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="po-status">Status Awal</label>
                    <select id="po-status" name="status" class="field-input">
                        <option value="pending">Menunggu (Pending)</option>
                        <option value="completed">Langsung Diterima (Completed)</option>
                    </select>
                    <p id="po-status-error" data-error-for="status" class="field-error hidden"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="po-invoice">No. Faktur (opsional)</label>
                    <input type="text" id="po-invoice" name="invoice_number" maxlength="50" placeholder="Otomatis jika kosong" aria-describedby="po-invoice-hint" data-base-describedby="po-invoice-hint" class="field-input font-mono">
                    <p id="po-invoice-hint" class="field-hint">Bila dikosongkan, nomor dibuat otomatis.</p>
                    <p id="po-invoice-error" data-error-for="invoice_number" class="field-error hidden"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="po-date">Tanggal PO <span class="text-red-500" aria-hidden="true">*</span></label>
                    <input type="date" id="po-date" name="purchase_date" required class="field-input">
                    <p id="po-date-error" data-error-for="purchase_date" class="field-error hidden"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="po-due-date">Tanggal Jatuh Tempo Pembayaran</label>
                    <input type="date" id="po-due-date" name="due_date" class="field-input" aria-describedby="po-due-date-hint" data-base-describedby="po-due-date-hint">
                    <p id="po-due-date-hint" class="field-hint">Batas akhir bayar ke supplier. Kosongkan bila tidak ada.</p>
                    <p id="po-due-date-error" data-error-for="due_date" class="field-error hidden"></p>
                </div>
            </div>
        </section>

        <!-- Daftar Barang -->
        <section class="surface-card p-6 sm:p-7 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="space-y-1">
                    <h3 class="text-base font-extrabold text-zinc-900">Daftar Barang</h3>
                    <p class="text-xs text-zinc-500">Tambahkan setiap produk beserta jumlah dan harga beli satuannya.</p>
                </div>
                <button type="button" id="po-add-row" class="btn btn-secondary btn-icon-start w-full sm:w-auto shrink-0">
                    <i data-lucide="plus" class="w-4 h-4 shrink-0"></i>
                    <span>Tambah Baris</span>
                </button>
            </div>
            <p id="po-items-error" data-error-for="items" class="field-error hidden"></p>

            <div>
                <div class="hidden md:grid md:grid-cols-12 md:gap-4 px-2 pb-2 text-xs font-bold uppercase tracking-wider text-zinc-500 border-b border-cream-dark" aria-hidden="true">
                    <span class="md:col-span-5">Produk</span>
                    <span class="md:col-span-2 text-end">Qty</span>
                    <span class="md:col-span-2 text-end">Harga Beli (Rp)</span>
                    <span class="md:col-span-2 text-end">Subtotal</span>
                    <span class="md:col-span-1"></span>
                </div>
                <div id="po-items-body" class="space-y-4 md:space-y-0">
                    <!-- Baris barang dirender oleh purchase-create.js -->
                </div>
            </div>
        </section>

        <!-- Ringkasan Biaya -->
        <section class="surface-card p-6 sm:p-7 space-y-6">
            <div class="space-y-1">
                <h3 class="text-base font-extrabold text-zinc-900">Ringkasan Biaya</h3>
                <p class="text-xs text-zinc-500">Total pasti tetap dihitung ulang oleh server saat disimpan.</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5 min-w-0">
                    <div class="field">
                        <label class="field-label" for="po-discount">Diskon (Rp)</label>
                        <input type="number" id="po-discount" name="discount" min="0" step="0.01" value="0" class="field-input text-end tabular-nums">
                        <p id="po-discount-error" data-error-for="discount" class="field-error hidden"></p>
                    </div>
                    <div class="field">
                        <label class="field-label" for="po-tax">Pajak (Rp)</label>
                        <input type="number" id="po-tax" name="tax" min="0" step="0.01" value="0" class="field-input text-end tabular-nums">
                        <p id="po-tax-error" data-error-for="tax" class="field-error hidden"></p>
                    </div>
                </div>
                <div class="lg:col-span-5 surface-inset p-5 space-y-2.5 text-sm min-w-0">
                    <div class="flex justify-between gap-4 text-zinc-600">
                        <span>Subtotal Barang</span>
                        <span id="po-subtotal" class="font-semibold tabular-nums">Rp 0</span>
                    </div>
                    <div class="flex justify-between gap-4 text-zinc-600">
                        <span>Diskon</span>
                        <span id="po-summary-discount" class="font-semibold tabular-nums">Rp 0</span>
                    </div>
                    <div class="flex justify-between gap-4 text-zinc-600">
                        <span>Pajak</span>
                        <span id="po-summary-tax" class="font-semibold tabular-nums">Rp 0</span>
                    </div>
                    <div class="border-t border-zinc-200/80 pt-3 flex justify-between items-baseline gap-4">
                        <span class="font-bold text-zinc-900">Perkiraan Total</span>
                        <span id="po-grand-total" class="text-xl font-black text-zinc-900 tabular-nums">Rp 0</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Action Bar -->
        <div class="surface-card form-actions-bar px-6 py-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-zinc-500 text-center sm:text-start">Kolom bertanda <span class="text-red-500 font-bold" aria-hidden="true">*</span> wajib diisi.</p>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-3">
                <a href="{{ route('pembelian.po') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" id="po-submit" class="btn btn-primary btn-icon-start">
                    <i data-lucide="save" class="w-4 h-4 shrink-0"></i>
                    <span>Simpan Pre-Order</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
