<!-- MODAL 1: CHECKOUT POS PAYMENT -->
<x-dialog id="payment-modal" title="Selesaikan Transaksi Penjualan" size="form" onclose="closePaymentModal()">
    <div class="dlg-body">
        <div class="text-center bg-canvas/60 p-4 rounded-xl border border-line">
            <span class="text-xs text-fg-subtle font-bold block uppercase">Total Tagihan Pembayaran</span>
            <h3 class="text-3xl font-black text-fg mt-1" id="payment-modal-total">Rp 0</h3>
        </div>

        <!-- Payment Method Select -->
        <div class="field">
            <span class="field-label">Metode Pembayaran</span>
            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="selectPaymentMethod('Tunai')" id="pay-btn-Tunai" class="pay-method-btn py-3 border border-accent-ring bg-accent-soft text-fg rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="banknote" class="w-5 h-5"></i> Tunai / Cash
                </button>
                <button type="button" onclick="selectPaymentMethod('Transfer')" id="pay-btn-Transfer" class="pay-method-btn py-3 border border-line hover:bg-canvas rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="send" class="w-5 h-5"></i> Bank Transfer
                </button>
                <button type="button" onclick="selectPaymentMethod('QRIS')" id="pay-btn-QRIS" class="pay-method-btn py-3 border border-line hover:bg-canvas rounded-xl text-xs font-bold flex flex-col items-center gap-1.5 transition-all">
                    <i data-lucide="qr-code" class="w-5 h-5"></i> QRIS GPN
                </button>
            </div>
        </div>

        <!-- Cash input (Visible when Tunai is active) -->
        <div id="cash-input-group" class="flex flex-col gap-y-4">
            <div class="grid grid-cols-3 gap-2">
                <button type="button" onclick="presetCashAmount()" class="btn btn-secondary text-xs">Uang pas</button>
                <button type="button" onclick="presetCashAmount(50000)" class="btn btn-secondary text-xs">50.000</button>
                <button type="button" onclick="presetCashAmount(100000)" class="btn btn-secondary text-xs">100.000</button>
            </div>
            <div class="field">
                <label class="field-label" for="cash-received-input">Nominal Uang Diterima</label>
                <input type="number" id="cash-received-input" min="0" oninput="calculateChange()" class="field-input text-lg font-black text-end" placeholder="0">
            </div>
            <div class="flex justify-between items-center text-sm font-semibold text-fg-muted bg-danger-soft/60 px-4 py-3 rounded-xl border border-danger-line">
                <span>Kembalian Uang Tunai</span>
                <span class="font-extrabold text-danger-text text-base" id="cash-change-display">Rp 0</span>
            </div>
        </div>

        <!-- Pengiriman: membuat Delivery Order bersama penjualan -->
        <div class="border-t border-line pt-4 flex flex-col gap-y-4">
            <label class="flex items-center gap-3 text-sm font-bold cursor-pointer">
                <input type="checkbox" id="delivery-toggle" onchange="toggleDelivery()" class="h-5 w-5 accent-accent">
                Kirim ke alamat pelanggan
            </label>
            <div id="delivery-fields" class="flex flex-col gap-y-4" hidden>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="field">
                        <label class="field-label" for="delivery-name">Nama penerima</label>
                        <input id="delivery-name" data-delivery="recipient_name" data-label="nama penerima" required maxlength="100" autocomplete="off" class="field-input">
                    </div>
                    <div class="field">
                        <label class="field-label" for="delivery-phone">No. HP</label>
                        <input id="delivery-phone" type="tel" data-delivery="phone" data-label="no. HP" required minlength="8" maxlength="30" autocomplete="off" placeholder="08..." class="field-input">
                    </div>
                </div>
                <div class="field">
                    <label class="field-label" for="delivery-address">Alamat lengkap</label>
                    <textarea id="delivery-address" data-delivery="address" data-label="alamat" required minlength="5" maxlength="500" rows="2" class="field-input"></textarea>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="field">
                        <label class="field-label" for="delivery-date">Jadwal kirim</label>
                        <input id="delivery-date" type="date" data-delivery="scheduled_date" data-label="jadwal kirim" required class="field-input">
                    </div>
                    <div class="field">
                        <label class="field-label" for="delivery-notes">Catatan (opsional)</label>
                        <input id="delivery-notes" data-delivery="notes" data-label="catatan" maxlength="255" autocomplete="off" placeholder="Patokan rumah" class="field-input">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-slot:footer>
        <button type="button" onclick="closePaymentModal()" class="btn btn-secondary">Batal</button>
        <button type="button" onclick="processPOSCheckout()" id="payment-submit" class="btn btn-primary">
            <i data-lucide="printer" class="w-4 h-4"></i> Proses &amp; Cetak Struk
        </button>
    </x-slot:footer>
</x-dialog>

<!-- MODAL 2: PRINT STRUK PREVIEW -->
<x-dialog id="receipt-modal" title="Pratinjau Struk" size="confirm" onclose="closeReceiptModal()">
    <div class="dlg-body">
        <!-- Isi struk. Gayanya RECEIPT_CSS di resources/js/sales.js, sama untuk pratinjau dan cetak. -->
        <div id="receipt-paper" data-width-mm="{{ config('pos.receipt_width_mm') }}" class="border border-line-strong p-4 bg-white rounded-xl flex justify-center">
            <div class="rcp">
                <div class="rcp-head">
                    <img src="{{ asset('images/logo-struk.png') }}" width="800" height="278" alt="{{ config('pos.store_name') }}">
                    @if (config('pos.store_address'))
                        <p>{{ config('pos.store_address') }}</p>
                    @endif
                    <p id="rec-cancelled" class="rcp-bold" hidden>*** DIBATALKAN ***</p>
                </div>
                <div class="rcp-info">
                    <p id="rec-no" class="rcp-bold">-</p>
                    <p id="rec-date">-</p>
                    <div class="rcp-meta">
                        <p><span>Kasir</span><span id="rec-cashier">-</span></p>
                        <p><span>Pelanggan</span><span id="rec-customer">-</span></p>
                        <p id="rec-recipient-row" hidden><span>Penerima</span><span id="rec-recipient"></span></p>
                        <p id="rec-delivery-row" hidden><span>Pengiriman</span><span id="rec-delivery"></span></p>
                    </div>
                </div>
                <div class="rcp-items">
                    <div class="rcp-item rcp-bold"><span>BARANG</span><span>QTY</span><span>HARGA</span><span>TOTAL</span></div>
                    <div id="rec-items"></div>
                </div>
                <div>
                    <p class="rcp-row"><span>SUBTOTAL</span><span id="rec-subtotal"></span></p>
                    <p class="rcp-row" id="rec-discount-row" hidden><span>DISKON <span id="rec-discount-percent"></span></span><span id="rec-discount"></span></p>
                    <p class="rcp-row rcp-total"><span>TOTAL</span><span id="rec-total"></span></p>
                    <p class="rcp-row"><span id="rec-method"></span><span id="rec-paid"></span></p>
                    <p class="rcp-row" id="rec-change-row" hidden><span>KEMBALI</span><span id="rec-change"></span></p>
                </div>
                <div class="rcp-foot">
                    <p>Terima kasih sudah berbelanja<br>di {{ config('pos.store_name') }}!</p>
                </div>
            </div>
        </div>
    </div>

    <x-slot:footer>
        <button type="button" onclick="closeReceiptModal()" class="btn btn-secondary">Tutup</button>
        <button type="button" onclick="printReceipt()" class="btn btn-primary">
            <i data-lucide="printer" class="w-4 h-4"></i> Cetak Struk
        </button>
    </x-slot:footer>
</x-dialog>

<!-- MODAL 4: STOCK MUTATION / TRANSFER -->
<x-dialog id="transfer-modal" title="Permohonan Mutasi / Transfer Stok" size="form" onclose="closeTransferModal()">
    <form id="transfer-form" onsubmit="saveTransfer(event)" class="flex flex-col flex-1 min-h-0">
        <div class="dlg-body">
            <div class="field">
                <label class="field-label" for="tf-warehouse">Gudang <span class="text-danger-text">*</span></label>
                <select id="tf-warehouse" name="warehouse_id" data-warehouse-select required class="field-input">
                    <option value="">Pilih Gudang</option>
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="tf-product">Pilih Produk <span class="text-danger-text">*</span></label>
                <select id="tf-product" name="product_id" required class="field-input">
                    <option value="">Pilih Produk</option>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
                <div class="field">
                    <label class="field-label" for="tf-qty">Jumlah Qty <span class="text-danger-text">*</span></label>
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
