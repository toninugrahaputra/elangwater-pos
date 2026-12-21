// Halaman Retur Pembelian: daftar retur dan form pembuatan retur ke supplier.
// Nilai retur dihitung server; angka "perkiraan" di form hanya untuk tampilan.
import { apiRequest } from './api.js';

const PER_PAGE = 10;

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));
const el = (id) => document.getElementById(id);
const rupiah = (value) => {
  const n = Number(value ?? 0);
  const hasCents = Math.abs(n * 100 % 100) > 0.001;
  return 'Rp ' + n.toLocaleString('id-ID', { minimumFractionDigits: hasCents ? 2 : 0, maximumFractionDigits: 2 });
};
const formatDate = (iso) => (iso
  ? new Date(String(iso).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
  : '-');

const state = { page: 1, meta: null, search: '', lines: [], purchaseId: null };

function message(text) {
  el('po-retur-table-body').innerHTML = `<tr><td colspan="6" class="py-8 text-center text-sm text-zinc-500">${text}</td></tr>`;
}

async function load() {
  message('Memuat data...');
  const params = new URLSearchParams({ page: state.page, per_page: PER_PAGE });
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
    el('retur-pagination').innerHTML = '';
  }
}

function renderPagination() {
  const box = el('retur-pagination');
  const m = state.meta;
  if (!m || m.total === 0) {
    box.innerHTML = '';
    return;
  }
  const btn = 'px-3 py-1.5 rounded-lg border border-cream-dark text-xs font-bold hover:bg-cream disabled:opacity-40 disabled:cursor-not-allowed';
  box.innerHTML = `
    <span class="text-xs text-zinc-500">Menampilkan ${esc(m.from ?? 0)} sampai ${esc(m.to ?? 0)} dari ${esc(m.total)} retur</span>
    <div class="flex items-center gap-2">
      <button type="button" class="${btn}" ${m.current_page <= 1 ? 'disabled' : ''} onclick="returGoto(${m.current_page - 1})">Sebelumnya</button>
      <span class="text-xs font-semibold text-zinc-600">Halaman ${esc(m.current_page)} dari ${esc(m.last_page)}</span>
      <button type="button" class="${btn}" ${m.current_page >= m.last_page ? 'disabled' : ''} onclick="returGoto(${m.current_page + 1})">Berikutnya</button>
    </div>`;
}

function clearErrors() {
  const summary = el('retur-form-error');
  summary.classList.add('hidden');
  summary.textContent = '';
  document.querySelectorAll('#retur-form [data-error-for]').forEach((p) => {
    p.classList.add('hidden');
    p.textContent = '';
  });
}

function showError(error) {
  const summary = el('retur-form-error');
  summary.textContent = error.message;
  summary.classList.remove('hidden');
  Object.entries(error.errors || {}).forEach(([field, messages]) => {
    const p = document.querySelector(`#retur-form [data-error-for="${field}"]`);
    if (p) {
      p.textContent = messages[0];
      p.classList.remove('hidden');
    }
  });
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
  if (state.lines.length === 0) {
    box.innerHTML = '';
    return;
  }
  box.innerHTML = `
    <table class="w-full text-left text-xs">
      <thead><tr class="border-b border-cream-dark text-zinc-500 uppercase font-bold">
        <th class="py-2 pr-2">Barang</th><th class="py-2 px-2">Dibeli</th><th class="py-2 px-2">Sudah diretur</th><th class="py-2 px-2">Qty retur</th>
      </tr></thead>
      <tbody class="divide-y divide-cream-dark">
        ${state.lines.map((l, i) => `
          <tr>
            <td class="py-2 pr-2"><span class="font-semibold">${esc(l.name)}</span><br><span class="text-zinc-400 font-mono text-[10px]">${esc(l.sku ?? '')}</span>
              <p data-error-for="items.${i}.product_id" class="text-[11px] text-red-600 mt-1 hidden"></p></td>
            <td class="py-2 px-2">${esc(l.qty)}</td>
            <td class="py-2 px-2">${esc(l.returned_qty)}</td>
            <td class="py-2 px-2">
              <input type="number" min="0" max="${esc(l.returnable_qty)}" step="1" value="0" data-line="${i}" ${l.returnable_qty === 0 ? 'disabled' : ''}
                class="retur-qty bg-cream border border-cream-dark rounded-lg px-2 py-1 w-20 text-sm">
              <span class="text-[10px] text-zinc-400">maks ${esc(l.returnable_qty)}</span>
              <p data-error-for="items.${i}.qty" class="text-[11px] text-red-600 mt-1 hidden"></p>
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
  el('retur-estimate').textContent = rupiah(total);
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

function openModal() {
  clearErrors();
  el('retur-form').reset();
  state.lines = [];
  state.purchaseId = null;
  renderLines();
  searchPurchases('');
  el('retur-date').value = new Date().toISOString().slice(0, 10);
  el('retur-modal').classList.remove('hidden');
}

function closeModal() {
  el('retur-modal').classList.add('hidden');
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
    closeModal();
    state.page = 1;
    await load();
    window.Swal?.fire({ icon: 'success', title: 'Retur dicatat', text: `${json.data.return_number}: nilai ${rupiah(json.data.total_amount)} mengurangi hutang supplier.` });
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
  if (!document.querySelector('[data-returns]')) return;

  let timer;
  el('retur-search')?.addEventListener('input', (e) => {
    clearTimeout(timer);
    timer = setTimeout(() => { state.search = e.target.value.trim(); state.page = 1; load(); }, 300);
  });
  let purchaseTimer;
  el('retur-purchase-search')?.addEventListener('input', (e) => {
    clearTimeout(purchaseTimer);
    purchaseTimer = setTimeout(() => searchPurchases(e.target.value.trim()), 300);
  });
  el('retur-purchase')?.addEventListener('change', (e) => selectPurchase(e.target.value));
  el('retur-form')?.addEventListener('submit', submit);

  window.returOpen = openModal;
  window.returClose = closeModal;
  window.returGoto = (page) => { state.page = Math.max(1, page); load(); };

  load();
}

document.addEventListener('DOMContentLoaded', init);
