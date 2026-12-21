<!-- Modal ekspor CSV. Logika di resources/js/exports.js. Data diambil dari database, bukan dari tabel contoh di halaman. -->
<div id="export-modal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl border border-cream-dark w-full max-w-md max-h-[90vh] overflow-y-auto shadow-2xl">
        <div class="bg-primary p-4 text-zinc-900 flex items-center justify-between">
            <span id="export-title" class="font-bold text-base">Ekspor Data</span>
            <button type="button" onclick="exportClose()" class="p-1 rounded-lg hover:bg-primary-dark" aria-label="Tutup"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <form id="export-form" class="p-6 space-y-4" novalidate>
            <div>
                <label class="text-xs font-bold text-zinc-500 block mb-1" for="export-dataset">Data yang diekspor</label>
                <select id="export-dataset" class="bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm font-bold"></select>
            </div>
            <div id="export-filters" class="space-y-3"></div>
            <p class="text-[11px] text-zinc-500 bg-cream/60 border border-cream-dark rounded-lg px-3 py-2">
                Berkas CSV berisi data sebenarnya dari database (bukan tabel contoh di halaman ini), dengan pemisah koma dan sandi UTF-8 agar terbaca di Excel.
            </p>
            <p id="export-error" class="hidden text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded-lg px-3 py-2" role="alert"></p>
            <div class="flex gap-2 pt-1">
                <button type="button" onclick="exportClose()" class="flex-1 py-2.5 rounded-xl border border-cream-dark text-sm font-bold hover:bg-cream">Batal</button>
                <button type="submit" id="export-submit" class="flex-1 py-2.5 rounded-xl bg-primary hover:bg-primary-dark text-zinc-900 text-sm font-bold disabled:opacity-60">Unduh CSV</button>
            </div>
        </form>
    </div>
</div>
