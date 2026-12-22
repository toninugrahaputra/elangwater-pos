@extends('layouts.app')

@section('content')
<div class="page-form-shell w-full max-w-6xl mx-auto space-y-6" data-returns-create data-redirect="{{ route('pembelian.retur') }}" data-permission="purchase-returns.create">
    <header class="space-y-3">
        <a href="{{ route('pembelian.retur') }}" class="back-link">
            <i data-lucide="arrow-left" class="w-4 h-4 shrink-0 rtl:rotate-180"></i>
            <span>Kembali ke Retur Pembelian</span>
        </a>
        <div class="space-y-1">
            <h2 class="text-2xl font-extrabold tracking-tight text-zinc-900">Buat Retur Pembelian</h2>
            <p class="text-zinc-500 text-sm">Pilih pembelian yang sudah diterima lalu tentukan jumlah barang yang dikembalikan. Retur yang sudah dicatat tidak bisa diubah atau dihapus.</p>
        </div>
    </header>

    <form id="retur-form" class="space-y-6" novalidate>
        <p id="retur-form-error" class="hidden field-summary-error" role="alert"></p>

        <!-- Pilih Pembelian -->
        <section class="surface-card p-6 sm:p-7 space-y-6">
            <div class="space-y-1">
                <h3 class="text-base font-extrabold text-zinc-900">Pilih Pembelian</h3>
                <p class="text-xs text-zinc-500">Hanya faktur pembelian berstatus selesai (sudah diterima) yang dapat diretur.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-5">
                <div class="field">
                    <label class="field-label" for="retur-purchase-search">Cari Faktur / Supplier</label>
                    <input id="retur-purchase-search" type="search" placeholder="Cari no. faktur atau nama supplier" class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="retur-purchase">Faktur Pembelian <span class="text-red-500" aria-hidden="true">*</span></label>
                    <select id="retur-purchase" name="purchase_id" required class="field-input">
                        <option value="">Memuat daftar pembelian...</option>
                    </select>
                    <p id="retur-purchase-error" data-error-for="purchase_id" class="field-error hidden"></p>
                </div>
            </div>
        </section>

        <!-- Barang yang Diretur -->
        <section class="surface-card p-6 sm:p-7 space-y-5">
            <div class="space-y-1">
                <h3 class="text-base font-extrabold text-zinc-900">Barang yang Diretur</h3>
                <p class="text-xs text-zinc-500">Isi jumlah retur pada barang yang dikembalikan (minimal 1 barang).</p>
            </div>
            <p class="text-xs text-zinc-500 sm:hidden" aria-hidden="true">Geser tabel ke samping untuk melihat semua kolom.</p>
            <div id="retur-lines" class="overflow-x-auto overscroll-x-contain">
                <p class="surface-inset text-sm text-zinc-500 py-8 px-4 text-center">Pilih faktur pembelian di atas untuk menampilkan daftar barang.</p>
            </div>
        </section>

        <!-- Detail & Estimasi -->
        <section class="surface-card p-6 sm:p-7 space-y-6">
            <div class="space-y-1">
                <h3 class="text-base font-extrabold text-zinc-900">Detail &amp; Estimasi Nilai</h3>
                <p class="text-xs text-zinc-500">Nilai pasti dihitung oleh server dan otomatis mengurangi hutang supplier.</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-7 space-y-5 min-w-0">
                    <div class="field sm:max-w-xs">
                        <label class="field-label" for="retur-date">Tanggal Retur</label>
                        <input id="retur-date" name="return_date" type="date" class="field-input">
                        <p id="retur-date-error" data-error-for="return_date" class="field-error hidden"></p>
                    </div>
                    <div class="field">
                        <label class="field-label" for="retur-notes">Keterangan (opsional)</label>
                        <textarea id="retur-notes" name="notes" rows="3" placeholder="Misalnya alasan retur atau kondisi barang" class="field-input"></textarea>
                        <p id="retur-notes-error" data-error-for="notes" class="field-error hidden"></p>
                    </div>
                </div>
                <div class="lg:col-span-5 surface-inset p-5 space-y-1.5 min-w-0">
                    <span class="text-xs text-zinc-500 font-bold uppercase tracking-wider">Perkiraan nilai retur</span>
                    <p id="retur-estimate" class="text-2xl font-black text-zinc-900 tabular-nums">Rp 0</p>
                    <p class="text-xs text-zinc-500">Nilai pasti dihitung sistem saat retur disimpan.</p>
                </div>
            </div>
        </section>

        <!-- Action Bar -->
        <div class="surface-card form-actions-bar px-6 py-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-zinc-500 text-center sm:text-start">Kolom bertanda <span class="text-red-500 font-bold" aria-hidden="true">*</span> wajib diisi.</p>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center gap-3">
                <a href="{{ route('pembelian.retur') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" id="retur-submit" class="btn btn-primary btn-icon-start">
                    <i data-lucide="save" class="w-4 h-4 shrink-0"></i>
                    <span>Simpan Retur</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
