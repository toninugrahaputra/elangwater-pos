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

<!-- MODAL 2: PRINT STRUK PREVIEW (Simulated receipt) -->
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
<x-dialog id="add-product-modal" title="Tambah Produk Baru" size="form" onclose="closeAddProductModal()">
    <form id="new-product-form" onsubmit="saveProduct(event)" class="flex flex-col flex-1 min-h-0">
        <div class="dlg-body">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
                <div class="field">
                    <label class="field-label" for="new-prod-name">Nama Produk <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-name" name="name" required class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-sku">SKU <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-sku" name="sku" required placeholder="ELG-XXX-XXX" class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-barcode">Barcode <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-barcode" name="barcode" required class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-cat">Kategori <span class="text-red-500">*</span></label>
                    <select id="new-prod-cat" name="category_id" required class="field-input">
                        <option>Galon</option>
                        <option>Botol</option>
                        <option>Gelas</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-brand">Brand <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-brand" name="brand_id" required class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-vol">Volume (Liter / ml / kardus) <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-vol" name="volume" required placeholder="19L atau 600ml" class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-unit">Satuan <span class="text-red-500">*</span></label>
                    <input type="text" id="new-prod-unit" name="unit_id" required placeholder="Galon, Box, Pcs" class="field-input">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-modal">Harga Modal <span class="text-red-500">*</span></label>
                    <input type="number" id="new-prod-modal" name="cost_price" required class="field-input text-end">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-retail">Harga Jual Retail <span class="text-red-500">*</span></label>
                    <input type="number" id="new-prod-retail" name="retail_price" required class="field-input text-end">
                </div>
                <div class="field">
                    <label class="field-label" for="new-prod-wholesale">Harga Jual Grosir <span class="text-red-500">*</span></label>
                    <input type="number" id="new-prod-wholesale" name="wholesale_price" required class="field-input text-end">
                </div>
            </div>
        </div>
        <div class="dlg-footer">
            <button type="button" onclick="closeAddProductModal()" class="btn btn-secondary">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Produk Baru</button>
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
