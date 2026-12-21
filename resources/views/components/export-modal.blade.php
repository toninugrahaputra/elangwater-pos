<!-- Modal ekspor CSV. Logika di resources/js/exports.js. Data diambil dari database, bukan dari tabel contoh di halaman. -->
<x-dialog id="export-modal" title="Ekspor Data" title-id="export-title" size="form" onclose="exportClose()">
    <form id="export-form" class="flex flex-col flex-1 min-h-0" novalidate>
        <div class="dlg-body">
            <div class="field">
                <label class="field-label" for="export-dataset">Data yang diekspor</label>
                <select id="export-dataset" class="field-input font-semibold"></select>
            </div>
            <div id="export-filters" class="flex flex-col gap-y-5"></div>
            <p class="text-xs text-zinc-600 bg-cream/70 border border-cream-dark rounded-xl px-4 py-3">
                Berkas CSV berisi data sebenarnya dari database (bukan tabel contoh di halaman ini), dengan pemisah koma dan sandi UTF-8 agar terbaca di Excel.
            </p>
            <p id="export-error" class="hidden field-summary-error" role="alert"></p>
        </div>
        <div class="dlg-footer">
            <button type="button" onclick="exportClose()" class="btn btn-secondary">Batal</button>
            <button type="submit" id="export-submit" class="btn btn-primary">Unduh CSV</button>
        </div>
    </form>
</x-dialog>
