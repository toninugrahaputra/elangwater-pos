<!-- MODAL 1: CHECKOUT POS PAYMENT -->
<x-dialog id="payment-modal" title="Selesaikan Transaksi Penjualan" size="form" onclose="closePaymentModal()">
    <div class="dlg-body">
        <div class="text-center bg-cream/60 p-4 rounded-xl border border-cream-dark">
            <span class="text-xs text-zinc-500 font-bold block uppercase">Total Tagihan Pembayaran</span>
            <h3 class="text-3xl font-black text-zinc-950 mt-1" id="payment-modal-total">Rp 0</h3>
        </div>

        <!-- Payment Method Select -->
        <div class="field">
            <span class="field-label">Metode Pembayaran</span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <button type="button" onclick="selectPaymentMethod('Tunai')" id="pay-btn-Tunai" class="pay-method-btn py-3 border border-primary bg-primary-light text-zinc-900 rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="banknote" class="w-5 h-5"></i> Tunai / Cash
                </button>
                <button type="button" onclick="selectPaymentMethod('Transfer')" id="pay-btn-Transfer" class="pay-method-btn py-3 border border-cream-dark hover:bg-cream rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="send" class="w-5 h-5"></i> Bank Transfer
                </button>
                <button type="button" onclick="selectPaymentMethod('QRIS')" id="pay-btn-QRIS" class="pay-method-btn py-3 border border-cream-dark hover:bg-cream rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="qr-code" class="w-5 h-5"></i> QRIS GPN
                </button>
                <button type="button" onclick="selectPaymentMethod('E-Wallet')" id="pay-btn-E-Wallet" class="pay-method-btn py-3 border border-cream-dark hover:bg-cream rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="smartphone" class="w-5 h-5"></i> E-Wallet
                </button>
            </div>
        </div>

        <!-- Cash input (Visible when Tunai is active) -->
        <div id="cash-input-group" class="flex flex-col gap-y-4">
            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="presetCashAmount(10000)" class="btn btn-secondary text-xs">10.000</button>
                <button type="button" onclick="presetCashAmount(50000)" class="btn btn-secondary text-xs">50.000</button>
                <button type="button" onclick="presetCashAmount(100000)" class="btn btn-secondary text-xs">100.000</button>
            </div>
            <div class="field">
                <label class="field-label" for="cash-received-input">Nominal Uang Diterima</label>
                <input type="number" id="cash-received-input" onkeyup="calculateChange()" class="field-input text-lg font-black text-end" placeholder="0">
            </div>
            <div class="flex justify-between items-center text-sm font-semibold text-zinc-600 bg-red-50/60 px-4 py-3 rounded-xl border border-red-100">
                <span>Kembalian Uang Tunai</span>
                <span class="font-extrabold text-red-600 text-base" id="cash-change-display">Rp 0</span>
            </div>
        </div>
    </div>

    <x-slot:footer>
        <button type="button" onclick="closePaymentModal()" class="btn btn-secondary">Batal</button>
        <button type="button" onclick="processPOSCheckout()" class="btn btn-primary">
            <i data-lucide="printer" class="w-4 h-4"></i> Proses &amp; Cetak Struk
        </button>
    </x-slot:footer>
</x-dialog>

<!-- MODAL 2: PRINT STRUK PREVIEW -->
<x-dialog id="receipt-modal" title="Pratinjau Struk" size="confirm" onclose="closeReceiptModal()">
    <div class="dlg-body">
        <!-- Struk Paper Mockup -->
        <div class="border border-zinc-300 p-4 bg-zinc-50 rounded-xl text-zinc-800 text-[11px] font-mono space-y-2">
            <div class="text-center border-b border-dashed border-zinc-400 pb-2">
                <p id="rec-header-title" class="font-bold text-xs uppercase">-</p>
                <p id="rec-header-email" class="text-[9px] text-zinc-500">-</p>
                <p id="rec-header-address" class="text-[9px] text-zinc-500">-</p>
            </div>
            <div class="space-y-1">
                <p>No: <span id="rec-no">-</span></p>
                <p>Tgl: <span id="rec-date">-</span></p>
                <p>Ksr: <span id="rec-cashier">{{ auth()->user()?->name ?? '-' }}</span></p>
                <p>Cust: <span id="rec-customer">-</span></p>
            </div>
            <div class="border-t border-b border-dashed border-zinc-400 py-1 space-y-1" id="rec-items">
                <!-- loaded dynamically -->
            </div>
            <div class="text-end space-y-0.5">
                <p>Subtotal: <span id="rec-subtotal">Rp 0</span></p>
                <p>Diskon: <span id="rec-discount">Rp 0</span></p>
                <p class="font-bold">Total: <span id="rec-total">Rp 0</span></p>
                <p>Bayar: <span id="rec-paid">Rp 0</span></p>
                <p>Kembali: <span id="rec-change">Rp 0</span></p>
            </div>
            <div class="text-center border-t border-dashed border-zinc-400 pt-2 text-[10px]">
                <p class="font-bold">TERIMA KASIH</p>
                <p id="rec-footer-text"></p>
            </div>
        </div>
    </div>

    <x-slot:footer>
        <button type="button" onclick="closeReceiptModal()" class="btn btn-secondary">Tutup</button>
        <button type="button" onclick="window.print();" class="btn btn-primary">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak Struk
        </button>
    </x-slot:footer>
</x-dialog>

<!-- MODAL 3: ADD NEW PRODUCT -->
<x-dialog id="add-product-modal" title="Tambah Produk Baru" size="wide" onclose="closeAddProductModal()">
    <form id="new-product-form" onsubmit="saveProduct(event)" class="flex flex-col flex-1 min-h-0" novalidate>
        <div class="dlg-body">
            <p id="new-product-error" class="hidden field-summary-error" role="alert"></p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
                <div class="field">
                    <label class="field-label" for="new-prod-name">Nama Produk <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-name" name="name" maxlength="255" required class="field-input">
                    <p data-error-for="name" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-sku">SKU <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-sku" name="sku" maxlength="50" required placeholder="ELG-XXX-XXX" class="field-input">
                    <p data-error-for="sku" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-barcode">Barcode</label>
                    <input type="text" id="new-prod-barcode" name="barcode" maxlength="50" placeholder="Opsional" class="field-input">
                    <p data-error-for="barcode" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-cat">Kategori <span class="text-red-500">*</span></label>
                    <select id="new-prod-cat" name="category_id" data-category-select required class="field-input">
                        <option value="">Pilih Kategori</option>
                    </select>
                    <p data-error-for="category_id" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-brand">Brand <span class="text-red-500">*</span></label>
                    <select id="new-prod-brand" name="brand_id" data-brand-select required class="field-input">
                        <option value="">Pilih Brand</option>
                    </select>
                    <p data-error-for="brand_id" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-unit">Satuan <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-unit" name="unit" list="new-prod-unit-list" maxlength="50" required placeholder="Galon, Box, Pcs" class="field-input">
                    <datalist id="new-prod-unit-list"></datalist>
                    <p data-error-for="unit" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-vol">Volume</label>
                    <input type="number" id="new-prod-vol" name="volume" min="0" step="0.01" placeholder="Contoh: 19 atau 600" class="field-input text-end">
                    <p data-error-for="volume" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-min-stock">Stok Minimum</label>
                    <input type="number" id="new-prod-min-stock" name="minimum_stock" min="0" step="1" value="0" class="field-input text-end">
                    <p data-error-for="minimum_stock" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-modal">Harga Beli / Modal <span class="text-red-500">*</span></label>
                    <input type="number" id="new-prod-modal" name="purchase_price" min="0" step="0.01" required class="field-input text-end">
                    <p data-error-for="purchase_price" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-retail">Harga Jual Retail <span class="text-red-500">*</span></label>
                    <input type="number" id="new-prod-retail" name="retail_price" min="0" step="0.01" required class="field-input text-end">
                    <p data-error-for="retail_price" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-wholesale">Harga Jual Grosir <span class="text-red-500">*</span></label>
                    <input type="number" id="new-prod-wholesale" name="wholesale_price" min="0" step="0.01" required class="field-input text-end">
                    <p data-error-for="wholesale_price" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-agency">Harga Agen</label>
                    <input type="number" id="new-prod-agency" name="agency_price" min="0" step="0.01" placeholder="Opsional" class="field-input text-end">
                    <p data-error-for="agency_price" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-status">Status</label>
                    <select id="new-prod-status" name="status" class="field-input">
                        <option value="active">Aktif</option>
                        <option value="inactive">Tidak Aktif</option>
                    </select>
                    <p data-error-for="status" class="field-error hidden" role="alert"></p>
                </div>
                <div class="field sm:col-span-2">
                    <span class="field-label" id="new-prod-image-label">Gambar Produk</span>
                    <div class="flex items-center gap-4" role="group" aria-labelledby="new-prod-image-label">
                        <div class="w-24 h-24 shrink-0 rounded-xl bg-cream-dark overflow-hidden flex items-center justify-center text-zinc-400">
                            <img id="new-prod-image-preview" alt="Pratinjau gambar produk" class="w-full h-full object-contain bg-white" hidden>
                            <span id="new-prod-image-placeholder"><i data-lucide="image" class="w-7 h-7"></i></span>
                        </div>
                        <div class="space-y-2 min-w-0">
                            <div class="flex flex-wrap gap-2">
                                <button type="button" id="new-prod-image-pick" class="btn btn-secondary">Pilih Gambar</button>
                                <button type="button" id="new-prod-image-remove" class="btn btn-secondary" hidden>Hapus Gambar</button>
                            </div>
                            <p class="field-hint">Opsional. JPG, PNG, atau WebP. Foto besar dikecilkan otomatis.</p>
                        </div>
                    </div>
                    <input type="file" id="new-prod-image" accept="image/jpeg,image/png,image/webp" class="hidden" tabindex="-1" aria-hidden="true">
                    <p data-error-for="image" class="field-error hidden" role="alert"></p>
                </div>
            </div>
        </div>
        <div class="dlg-footer">
            <button type="button" onclick="closeAddProductModal()" class="btn btn-secondary">Batal</button>
            <button type="submit" id="new-product-submit" class="btn btn-primary">Simpan Produk Baru</button>
        </div>
    </form>
</x-dialog>

<!-- MODAL 4: STOCK MUTATION / TRANSFER -->
<x-dialog id="transfer-modal" title="Permohonan Mutasi / Transfer Stok" size="form" onclose="closeTransferModal()">
    <form id="transfer-form" onsubmit="saveTransfer(event)" class="flex flex-col flex-1 min-h-0">
        <div class="dlg-body">
            <div class="field">
                <label class="field-label" for="tf-warehouse">Gudang <span class="text-red-500">*</span></label>
                <select id="tf-warehouse" name="warehouse_id" data-warehouse-select required class="field-input">
                    <option value="">Pilih Gudang</option>
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="tf-product">Pilih Produk <span class="text-red-500">*</span></label>
                <select id="tf-product" name="product_id" required class="field-input">
                    <option value="">Pilih Produk</option>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
                <div class="field">
                    <label class="field-label" for="tf-qty">Jumlah Qty <span class="text-red-500">*</span></label>
                    <input type="number" id="tf-qty" name="quantity" required step="1" class="field-input" placeholder="Positif masuk, negatif keluar">
                </div>
                <div class="field">
                    <label class="field-label" for="tf-ref">Nomor Referensi (opsional)</label>
                    <input type="text" id="tf-ref" name="reference_number" maxlength="100" class="field-input" placeholder="Otomatis jika kosong">
                </div>
            </div>
            <div class="field">
                <label class="field-label" for="tf-notes">Catatan (opsional)</label>
                <textarea id="tf-notes" name="notes" rows="2" class="field-input" placeholder="Keterangan atau alasan mutasi"></textarea>
            </div>
        </div>
        <div class="dlg-footer">
            <button type="button" onclick="closeTransferModal()" class="btn btn-secondary">Batal</button>
            <button type="submit" class="btn btn-primary">Kirim Permohonan</button>
        </div>
    </form>
</x-dialog>
