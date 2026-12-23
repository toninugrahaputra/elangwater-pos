// Halaman Buat Pre-Order Pembelian: mendukung multi-item (items[]) ke POST /api/purchases.
import { apiRequest } from './api.js';
import { esc, toast } from './dialog.js';

const el = (id) => document.getElementById(id);

const rupiah = (value) => {
  const n = Number(value ?? 0);
  const hasCents = Math.abs((n * 100) % 100) > 0.001;
  return 'Rp ' + n.toLocaleString('id-ID', {
    minimumFractionDigits: hasCents ? 2 : 0,
    maximumFractionDigits: 2,
  });
};

const state = {
  suppliers: [],
  warehouses: [],
  products: [],
  rows: [{ product_id: '', qty: '1', cost_price: '' }],
  redirect: '/pembelian/po',
};

function clearErrors(form) {
  const summary = el('po-form-error');
  if (summary) {
    summary.textContent = '';
    summary.classList.add('hidden');
  }
  form.querySelectorAll('[data-error-for]').forEach((p) => {
    p.textContent = '';
    p.classList.add('hidden');
  });
  form.querySelectorAll('.field-input').forEach((input) => {
    input.removeAttribute('aria-invalid');
    input.classList.remove('field-invalid');
    const base = input.getAttribute('data-base-describedby');
    if (base) {
      input.setAttribute('aria-describedby', base);
    } else {
      input.removeAttribute('aria-describedby');
    }
  });
}

function showErrors(form, error) {
  const summary = el('po-form-error');
  if (summary) {
    summary.textContent = error?.message || 'Gagal menyimpan pembelian.';
    summary.classList.remove('hidden');
  }
  let firstInvalid = null;
  Object.entries(error?.errors || {}).forEach(([field, messages]) => {
    const msg = Array.isArray(messages) ? messages[0] : String(messages);
    const p = form.querySelector(`[data-error-for="${field}"]`);
    if (p) {
      p.textContent = msg;
      p.classList.remove('hidden');
      if (!p.id) p.id = `po-err-${field.replace(/[^a-zA-Z0-9_-]/g, '-')}`;
    }
    const input = form.querySelector(`[data-field="${field}"]`) || form.querySelector(`[name="${field}"]`);
    if (input) {
      input.setAttribute('aria-invalid', 'true');
      input.classList.add('field-invalid');
      const described = [input.getAttribute('data-base-describedby'), p?.id].filter(Boolean).join(' ');
      if (described) input.setAttribute('aria-describedby', described);
      if (!firstInvalid) firstInvalid = input;
    }
  });
  firstInvalid?.focus();
}

function updateSummary() {
  let subtotal = 0;
  state.rows.forEach((row, idx) => {
    const qty = Number(row.qty || 0);
    const price = Number(row.cost_price || 0);
    const lineTotal = Number.isFinite(qty) && Number.isFinite(price) && qty > 0 && price >= 0
      ? qty * price
      : 0;
    subtotal += lineTotal;
    const lineEl = el(`po-row-subtotal-${idx}`);
    if (lineEl) lineEl.textContent = rupiah(lineTotal);
  });

  const discount = Math.max(0, Number(el('po-discount')?.value || 0) || 0);
  const tax = Math.max(0, Number(el('po-tax')?.value || 0) || 0);
  const grandTotal = Math.max(0, subtotal - discount + tax);

  if (el('po-subtotal')) el('po-subtotal').textContent = rupiah(subtotal);
  if (el('po-summary-discount')) el('po-summary-discount').textContent = rupiah(discount);
  if (el('po-summary-tax')) el('po-summary-tax').textContent = rupiah(tax);
  if (el('po-grand-total')) el('po-grand-total').textContent = rupiah(grandTotal);
}

function renderRows() {
  const container = el('po-items-body');
  if (!container) return;

  const canRemove = state.rows.length > 1;
  const productOptions = state.products.map((p) => (
    `<option value="${esc(p.id)}">${esc(p.name)} (${esc(p.sku)})</option>`
  )).join('');

  container.innerHTML = state.rows.map((row, idx) => {
    const prodId = `po-item-product-${idx}`;
    const qtyId = `po-item-qty-${idx}`;
    const priceId = `po-item-price-${idx}`;
    return `
      <div class="surface-inset p-4 space-y-4 md:space-y-0 md:rounded-none md:bg-transparent md:shadow-none md:border-0 md:border-t md:border-line md:first:border-t-0 md:px-2 md:py-4" data-po-row="${idx}">
        <div class="flex items-center justify-between gap-3 md:hidden">
          <span class="text-xs font-bold uppercase tracking-wider text-fg-subtle">Barang #${idx + 1}</span>
          <button type="button" data-remove-row="${idx}" ${canRemove ? '' : 'disabled'}
            class="btn btn-ghost-danger text-xs"
            aria-label="Hapus barang baris ${idx + 1}">
            <i data-lucide="trash-2" class="w-4 h-4 shrink-0"></i>
            <span>Hapus</span>
          </button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
          <div class="field md:col-span-5">
            <label class="field-label md:sr-only" for="${prodId}">Produk <span class="text-danger-text" aria-hidden="true">*</span></label>
            <select id="${prodId}" data-row-field="product_id" data-row-index="${idx}" data-field="items.${idx}.product_id" required class="field-input">
              <option value="">Pilih Produk</option>
              ${productOptions}
            </select>
            <p id="po-item-product-error-${idx}" data-error-for="items.${idx}.product_id" class="field-error hidden"></p>
          </div>
          <div class="field md:col-span-2">
            <label class="field-label md:sr-only" for="${qtyId}">Qty <span class="text-danger-text" aria-hidden="true">*</span></label>
            <input type="number" id="${qtyId}" data-row-field="qty" data-row-index="${idx}" data-field="items.${idx}.qty" min="1" step="1" value="${esc(row.qty)}" required class="field-input text-end tabular-nums">
            <p id="po-item-qty-error-${idx}" data-error-for="items.${idx}.qty" class="field-error hidden"></p>
          </div>
          <div class="field md:col-span-2">
            <label class="field-label md:sr-only" for="${priceId}">Harga Beli (Rp) <span class="text-danger-text" aria-hidden="true">*</span></label>
            <input type="number" id="${priceId}" data-row-field="cost_price" data-row-index="${idx}" data-field="items.${idx}.cost_price" min="0" step="0.01" value="${esc(row.cost_price)}" placeholder="0" required class="field-input text-end tabular-nums">
            <p id="po-item-price-error-${idx}" data-error-for="items.${idx}.cost_price" class="field-error hidden"></p>
          </div>
          <div class="field md:col-span-2">
            <span class="field-label md:sr-only">Subtotal</span>
            <p id="po-row-subtotal-${idx}" class="min-h-11 flex items-center justify-end text-sm font-extrabold text-fg tabular-nums">Rp 0</p>
          </div>
          <div class="hidden md:flex md:col-span-1 items-center justify-end">
            <button type="button" data-remove-row="${idx}" ${canRemove ? '' : 'disabled'}
              class="btn btn-ghost-danger w-11 px-0"
              aria-label="Hapus barang baris ${idx + 1}" title="Hapus baris">
              <i data-lucide="trash-2" class="w-4 h-4 shrink-0"></i>
            </button>
          </div>
        </div>
      </div>`;
  }).join('');

  state.rows.forEach((row, idx) => {
    const sel = el(`po-item-product-${idx}`);
    if (sel) sel.value = String(row.product_id || '');
  });

  container.querySelectorAll('[data-row-field]').forEach((input) => {
    const handler = (event) => {
      const idx = Number(event.target.dataset.rowIndex);
      const key = event.target.dataset.rowField;
      state.rows[idx][key] = event.target.value;

      // Isi otomatis harga beli dari master produk jika masih kosong.
      if (key === 'product_id' && event.target.value) {
        const prod = state.products.find((p) => String(p.id) === String(event.target.value));
        if (prod && (!state.rows[idx].cost_price || state.rows[idx].cost_price === '')) {
          const priceInput = el(`po-item-price-${idx}`);
          const defaultPrice = prod.purchase_price ?? '';
          state.rows[idx].cost_price = String(defaultPrice);
          if (priceInput) priceInput.value = String(defaultPrice);
        }
      }
      updateSummary();
    };
    input.addEventListener('input', handler);
    input.addEventListener('change', handler);
  });

  container.querySelectorAll('[data-remove-row]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (state.rows.length <= 1) return;
      const idx = Number(btn.dataset.removeRow);
      state.rows.splice(idx, 1);
      renderRows();
    });
  });

  if (window.lucide) window.lucide.createIcons();
  updateSummary();
}

async function loadOptions(form) {
  const submitBtn = el('po-submit');
  const supplierSel = el('po-supplier');
  const warehouseSel = el('po-warehouse');
  try {
    const [supRes, whRes, prodRes] = await Promise.all([
      apiRequest('/suppliers?per_page=100'),
      apiRequest('/warehouses?per_page=100'),
      apiRequest('/products?per_page=1000'),
    ]);
    state.suppliers = Array.isArray(supRes?.data) ? supRes.data : [];
    state.warehouses = Array.isArray(whRes?.data) ? whRes.data : [];
    state.products = Array.isArray(prodRes?.data) ? prodRes.data : [];

    if (supplierSel) {
      supplierSel.innerHTML = '<option value="">Pilih Supplier</option>' + state.suppliers.map((s) => (
        `<option value="${esc(s.id)}">${esc(s.name)}</option>`
      )).join('');
    }
    if (warehouseSel) {
      warehouseSel.innerHTML = '<option value="">Pilih Gudang</option>' + state.warehouses.map((w) => (
        `<option value="${esc(w.id)}">${esc(w.name)}</option>`
      )).join('');
    }

    renderRows();

    if (!state.suppliers.length || !state.warehouses.length || !state.products.length) {
      showErrors(form, new Error('Pastikan data supplier, gudang, dan produk sudah tersedia sebelum membuat pre-order.'));
      if (submitBtn) submitBtn.disabled = true;
    }
  } catch (error) {
    if (supplierSel) supplierSel.innerHTML = '<option value="">Gagal memuat</option>';
    if (warehouseSel) warehouseSel.innerHTML = '<option value="">Gagal memuat</option>';
    const msg = error?.status === 403
      ? 'Anda tidak memiliki izin untuk memuat data supplier, gudang, atau produk.'
      : `Gagal memuat data referensi: ${error?.message || 'Terjadi kesalahan.'}`;
    showErrors(form, new Error(msg));
    if (submitBtn) submitBtn.disabled = true;
  }
}

async function handleSubmit(event) {
  event.preventDefault();
  const form = event.target;
  clearErrors(form);

  const clientErrors = {};
  const supplierVal = el('po-supplier')?.value?.trim() || '';
  const warehouseVal = el('po-warehouse')?.value?.trim() || '';
  const dateVal = el('po-date')?.value?.trim() || '';
  const dueDateVal = el('po-due-date')?.value?.trim() || '';
  const invoiceVal = el('po-invoice')?.value?.trim() || '';
  const statusVal = el('po-status')?.value || 'pending';
  const discountVal = el('po-discount')?.value?.trim();
  const taxVal = el('po-tax')?.value?.trim();

  if (!supplierVal) clientErrors.supplier_id = ['Supplier wajib dipilih.'];
  if (!warehouseVal) clientErrors.warehouse_id = ['Gudang tujuan wajib dipilih.'];
  if (!dateVal) clientErrors.purchase_date = ['Tanggal PO wajib diisi.'];
  if (dueDateVal && dateVal && dueDateVal < dateVal) {
    clientErrors.due_date = ['Tanggal jatuh tempo tidak boleh sebelum tanggal PO.'];
  }

  const seenProducts = new Set();
  const items = [];
  state.rows.forEach((row, idx) => {
    const pid = String(row.product_id || '').trim();
    const qty = Number(row.qty);
    const priceRaw = String(row.cost_price ?? '').trim();
    const price = Number(priceRaw);

    if (!pid) {
      clientErrors[`items.${idx}.product_id`] = ['Pilih produk.'];
    } else if (seenProducts.has(pid)) {
      clientErrors[`items.${idx}.product_id`] = ['Produk sudah dipilih di baris lain.'];
    } else {
      seenProducts.add(pid);
    }
    if (!Number.isInteger(qty) || qty < 1) {
      clientErrors[`items.${idx}.qty`] = ['Qty minimal 1 (bilangan bulat).'];
    }
    if (priceRaw === '' || !Number.isFinite(price) || price < 0) {
      clientErrors[`items.${idx}.cost_price`] = ['Harga beli tidak valid.'];
    }

    if (pid && Number.isInteger(qty) && qty >= 1 && priceRaw !== '' && Number.isFinite(price) && price >= 0) {
      items.push({ product_id: parseInt(pid, 10), qty, cost_price: price });
    }
  });

  if (Object.keys(clientErrors).length > 0) {
    const err = new Error('Periksa kembali isian yang ditandai.');
    err.errors = clientErrors;
    showErrors(form, err);
    return;
  }

  const payload = {
    invoice_number: invoiceVal || null,
    supplier_id: parseInt(supplierVal, 10),
    warehouse_id: parseInt(warehouseVal, 10),
    purchase_date: dateVal,
    due_date: dueDateVal || null,
    status: statusVal,
    discount: discountVal ? parseFloat(discountVal) : 0,
    tax: taxVal ? parseFloat(taxVal) : 0,
    items,
  };

  const submitBtn = el('po-submit');
  if (submitBtn) submitBtn.disabled = true;
  try {
    const json = await apiRequest('/purchases', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    const inv = json?.data?.invoice_number || '';
    toast.flash('success', inv ? `Pre-Order ${inv} berhasil disimpan.` : 'Pre-Order berhasil disimpan.', 'Pre-Order Dibuat');
    window.location.href = state.redirect;
  } catch (error) {
    if (error?.status === 403) {
      error = new Error('Anda tidak memiliki izin untuk membuat pembelian.');
    }
    showErrors(form, error);
    if (error?.status !== 422) {
      toast.error(error?.message || 'Gagal menyimpan pre-order.');
    }
  } finally {
    if (submitBtn) submitBtn.disabled = false;
  }
}

function init() {
  const root = document.querySelector('[data-purchase-create]');
  if (!root) return;

  state.redirect = root.dataset.redirect || '/pembelian/po';
  const form = el('po-create-form');
  if (!form) return;

  if (el('po-date') && !el('po-date').value) {
    el('po-date').value = new Date().toISOString().slice(0, 10);
  }

  el('po-add-row')?.addEventListener('click', () => {
    state.rows.push({ product_id: '', qty: '1', cost_price: '' });
    renderRows();
    const lastSelect = el(`po-item-product-${state.rows.length - 1}`);
    lastSelect?.focus();
  });

  el('po-discount')?.addEventListener('input', updateSummary);
  el('po-tax')?.addEventListener('input', updateSummary);
  form.addEventListener('submit', handleSubmit);

  renderRows();
  loadOptions(form);
}

document.addEventListener('DOMContentLoaded', init);
