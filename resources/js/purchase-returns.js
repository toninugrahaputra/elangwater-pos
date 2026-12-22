// Halaman Retur Pembelian: daftar retur dan form pembuatan retur ke supplier.
// Nilai retur dihitung server; angka "perkiraan" di form hanya untuk tampilan.
import { apiRequest } from './api.js';
import { esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';

const el = (id) => document.getElementById(id);
const rupiah = (value) => {
  const n = Number(value ?? 0);
  const hasCents = Math.abs(n * 100 % 100) > 0.001;
  return 'Rp ' + n.toLocaleString('id-ID', { minimumFractionDigits: hasCents ? 2 : 0, maximumFractionDigits: 2 });
};
const formatDate = (iso) => (iso
  ? new Date(String(iso).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
  : '-');

const state = { page: 1, meta: null, search: '', lines: [], purchaseId: null, redirect: null };

function message(text) {
  el('po-retur-table-body').innerHTML = `<tr><td colspan="6" class="py-8 text-center text-sm text-zinc-500">${text}</td></tr>`;
}

async function load() {
  message('Memuat data...');
  const params = new URLSearchParams({ page: state.page, per_page: tablePageSize() });
  if (state.search) params.set('search', state.search);
  try {
    const json = await apiRequest(`/purchase-returns?${params}`);
    state.meta = json.meta;
    if (json.data.length === 0) {
      message(state.search ? 'Tidak ada retur yang cocok dengan pencarian.' : 'Belum ada retur pembelian.');
    } else {
      el('po-retur-table-body').innerHTML = json.data.map((r) => `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">${esc(r.return_number)}</td>
          <td class="py-3 px-4"><span class="font-semibold">${esc(r.purchase?.supplier?.name ?? '-')}</span><br><span class="text-zinc-400 font-mono text-[10px]">${esc(r.purchase?.invoice_number ?? '')}</span></td>
          <td class="py-3 px-4 text-zinc-500">${esc(formatDate(r.return_date))}</td>
          <td class="py-3 px-4 text-zinc-600">${(r.items ?? []).map((i) => `${esc(i.product?.name ?? '-')} (${esc(i.qty)})`).join(', ')}</td>
          <td class="py-3 px-4 font-bold">${rupiah(r.total_amount)}</td>
          <td class="py-3 px-4 text-zinc-500">${esc(r.notes || '-')}</td>
        </tr>`).join('');
    }
    renderPagination();
  } catch (error) {
    message(error.status === 403 ? 'Anda tidak memiliki izin untuk melihat data ini.' : `Gagal memuat data: ${esc(error.message)}`);
    renderServerPager(el('retur-pagination'), null);
  }
}

function renderPagination() {
  renderServerPager(el('retur-pagination'), state.meta, {
    noun: 'retur',
    onPage: (page) => { state.page = page; load(); },
  });
}

function clearErrors() {
  const summary = el('retur-form-error');
  if (summary) {
    summary.classList.add('hidden');
    summary.textContent = '';
  }
  document.querySelectorAll('#retur-form [data-error-for]').forEach((p) => {
    p.classList.add('hidden');
    p.textContent = '';
  });
  document.querySelectorAll('#retur-form .field-input, #retur-form .retur-qty').forEach((input) => {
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

function showError(error) {
  const summary = el('retur-form-error');
  if (summary) {
    summary.textContent = error.message;
    summary.classList.remove('hidden');
  }
  let firstInvalid = null;
  Object.entries(error.errors || {}).forEach(([field, messages]) => {
    const p = document.querySelector(`#retur-form [data-error-for="${field}"]`);
    if (p) {
      p.textContent = messages[0];
      p.classList.remove('hidden');
      if (!p.id) p.id = `retur-err-${field.replace(/[^a-zA-Z0-9_-]/g, '-')}`;
    }
    const input = document.querySelector(`#retur-form [data-field="${field}"]`)
      || document.querySelector(`#retur-form [name="${field}"]`);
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

async function searchPurchases(term) {
  const select = el('retur-purchase');
  const params = new URLSearchParams({ status: 'completed', per_page: 20 });
  if (term) params.set('search', term);
  try {
    const json = await apiRequest(`/purchases?${params}`);
    select.innerHTML = '<option value="">Pilih pembelian yang sudah diterima</option>' + json.data.map((p) =>
      `<option value="${esc(p.id)}">${esc(p.invoice_number)} - ${esc(p.supplier?.name ?? '-')} (${esc(formatDate(p.purchase_date))})</option>`).join('');
    if (json.data.length === 0) select.innerHTML = '<option value="">Tidak ada pembelian yang cocok</option>';
  } catch (error) {
    select.innerHTML = `<option value="">Gagal memuat: ${esc(error.message)}</option>`;
  }
}

function renderLines() {
  const box = el('retur-lines');
  if (!box) return;
  if (!state.purchaseId) {
    box.innerHTML = '<p class="surface-inset text-sm text-zinc-500 py-8 px-4 text-center">Pilih faktur pembelian di atas untuk menampilkan daftar barang.</p>';
    updateEstimate();
    return;
  }
  if (state.lines.length === 0) {
    box.innerHTML = '<p class="surface-inset text-sm text-zinc-500 py-8 px-4 text-center">Tidak ada barang yang dapat diretur pada faktur ini.</p>';
    updateEstimate();
    return;
  }
  box.innerHTML = `
    <table class="w-full min-w-[560px] text-start text-xs">
      <thead><tr class="border-b border-cream-dark text-zinc-500 uppercase font-bold">
        <th class="py-3 px-3 text-start">Barang</th>
        <th class="py-3 px-3 text-end">Dibeli</th>
        <th class="py-3 px-3 text-end">Sudah diretur</th>
        <th class="py-3 px-3 text-start">Qty retur</th>
      </tr></thead>
      <tbody class="divide-y divide-cream-dark">
        ${state.lines.map((l, i) => `
          <tr>
            <td class="py-3 px-3"><span class="font-semibold text-sm text-zinc-900">${esc(l.name)}</span><br><span class="text-zinc-500 font-mono text-[11px]">${esc(l.sku ?? '')}</span>
              <p id="retur-item-prod-err-${i}" data-error-for="items.${i}.product_id" class="field-error mt-1 hidden"></p></td>
            <td class="py-3 px-3 text-end text-sm tabular-nums">${esc(l.qty)}</td>
            <td class="py-3 px-3 text-end text-sm tabular-nums">${esc(l.returned_qty)}</td>
            <td class="py-3 px-3">
              <div class="flex items-center gap-3">
                <input id="retur-qty-${i}" type="number" min="0" max="${esc(l.returnable_qty)}" step="1" value="0" data-line="${i}" data-field="items.${i}.qty" aria-label="Qty retur ${esc(l.name)}" aria-describedby="retur-qty-hint-${i}" data-base-describedby="retur-qty-hint-${i}" ${l.returnable_qty === 0 ? 'disabled' : ''}
                  class="retur-qty field-input w-24 text-end tabular-nums">
                <span id="retur-qty-hint-${i}" class="text-xs text-zinc-500 whitespace-nowrap">maks ${esc(l.returnable_qty)}</span>
              </div>
              <p id="retur-item-qty-err-${i}" data-error-for="items.${i}.qty" class="field-error mt-1 hidden"></p>
            </td>
          </tr>`).join('')}
      </tbody>
    </table>`;
  box.querySelectorAll('.retur-qty').forEach((input) => input.addEventListener('input', updateEstimate));
  updateEstimate();
}

function updateEstimate() {
  let total = 0;
  document.querySelectorAll('.retur-qty').forEach((input) => {
    const line = state.lines[Number(input.dataset.line)];
    total += Number(input.value || 0) * Number(line.estimated_unit_amount);
  });
  const estimateEl = el('retur-estimate');
  if (estimateEl) estimateEl.textContent = rupiah(total);
}

async function selectPurchase(id) {
  clearErrors();
  state.lines = [];
  state.purchaseId = id || null;
  renderLines();
  if (!id) return;
  try {
    const { data } = await apiRequest(`/purchases/${id}/returnable`);
    state.lines = data.lines;
    renderLines();
  } catch (error) {
    showError(error);
  }
}

async function submit(event) {
  event.preventDefault();
  clearErrors();

  const items = [];
  const indexMap = []; // posisi di payload -> posisi baris di form, untuk memetakan galat
  document.querySelectorAll('.retur-qty').forEach((input) => {
    const qty = Number(input.value || 0);
    if (qty > 0) {
      const lineIndex = Number(input.dataset.line);
      items.push({ product_id: state.lines[lineIndex].product_id, qty });
      indexMap.push(lineIndex);
    }
  });

  if (!state.purchaseId) {
    showError(new Error('Pilih pembelian terlebih dahulu.'));
    return;
  }
  if (items.length === 0) {
    showError(new Error('Isi jumlah retur minimal pada satu barang.'));
    return;
  }

  const form = new FormData(event.target);
  const body = {
    purchase_id: Number(state.purchaseId),
    return_date: form.get('return_date') || null,
    notes: (form.get('notes') ?? '').toString().trim() || null,
    items,
  };

  const button = el('retur-submit');
  button.disabled = true;
  try {
    const json = await apiRequest('/purchase-returns', { method: 'POST', body: JSON.stringify(body) });
    const msg = `${json.data.return_number}: nilai ${rupiah(json.data.total_amount)} mengurangi hutang supplier.`;
    if (state.redirect) {
      toast.flash('success', msg, 'Retur dicatat');
      window.location.href = state.redirect;
      return;
    }
    state.page = 1;
    await load();
    toast.success(msg, 'Retur dicatat');
  } catch (error) {
    // Galat per baris dikirim server sebagai items.N.*; N menunjuk posisi di payload, bukan di form.
    const mapped = {};
    Object.entries(error.errors || {}).forEach(([key, messages]) => {
      mapped[key.replace(/^items\.(\d+)\./, (_, n) => `items.${indexMap[Number(n)] ?? n}.`)] = messages;
    });
    const out = new Error(error.status === 403 ? 'Anda tidak memiliki izin untuk aksi ini.' : error.message);
    out.errors = mapped;
    showError(out);
  } finally {
    button.disabled = false;
  }
}

function init() {
  const listRoot = document.querySelector('[data-returns]');
  const createRoot = document.querySelector('[data-returns-create]');
  if (!listRoot && !createRoot) return;

  if (listRoot) {
    let timer;
    el('retur-search')?.addEventListener('input', (e) => {
      clearTimeout(timer);
      timer = setTimeout(() => { state.search = e.target.value.trim(); state.page = 1; load(); }, 300);
    });
    load();
  }

  if (createRoot) {
    state.redirect = createRoot.dataset.redirect || '/pembelian/retur';
    let purchaseTimer;
    el('retur-purchase-search')?.addEventListener('input', (e) => {
      clearTimeout(purchaseTimer);
      purchaseTimer = setTimeout(() => searchPurchases(e.target.value.trim()), 300);
    });
    el('retur-purchase')?.addEventListener('change', (e) => selectPurchase(e.target.value));
    el('retur-form')?.addEventListener('submit', submit);
    if (el('retur-date') && !el('retur-date').value) {
      el('retur-date').value = new Date().toISOString().slice(0, 10);
    }
    searchPurchases('');
  }
}

document.addEventListener('DOMContentLoaded', init);
