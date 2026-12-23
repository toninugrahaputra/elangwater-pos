// Halaman Pembayaran Hutang ke Supplier (keuangan/hutang).
// Semua angka berasal dari API; di sini hanya ditampilkan. Pembayaran dicek ulang oleh server.
import { apiRequest } from './api.js';
import { renderServerPager, tablePageSize } from './pagination.js';


const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);
const el = (id) => document.getElementById(id);

// Nilai uang dari API berupa string "1234.50"; hanya untuk tampilan.
const rupiah = (value) => {
  const n = Number(value ?? 0);
  const hasCents = Math.abs(n * 100 % 100) > 0.001;
  return 'Rp ' + n.toLocaleString('id-ID', { minimumFractionDigits: hasCents ? 2 : 0, maximumFractionDigits: 2 });
};

const formatDate = (iso) => {
  if (!iso) return '-';
  const d = new Date(`${String(iso).slice(0, 10)}T00:00:00`);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};

const state = { page: 1, meta: null, rows: [], supplierId: '', status: '', search: '', payingId: null };

function statusBadge(row) {
  if (row.is_overdue) return '<span class="px-2 py-0.5 bg-danger-soft text-danger-text rounded font-bold text-[10px]">Terlambat</span>';
  if (row.payment_status === 'partial') return '<span class="px-2 py-0.5 bg-warning-soft text-warning-text rounded font-bold text-[10px]">Dicicil</span>';
  return '<span class="px-2 py-0.5 bg-sunken text-fg-secondary rounded font-bold text-[10px]">Belum dibayar</span>';
}

function message(container, text, columns) {
  container.innerHTML = `<tr><td colspan="${columns}" class="py-8 text-center text-sm text-fg-subtle">${text}</td></tr>`;
}

async function loadSummary() {
  const body = el('hutang-summary-body');
  try {
    const { data } = await apiRequest('/payables/summary');
    el('hutang-total').textContent = rupiah(data.totals.total_outstanding);
    el('hutang-due').textContent = rupiah(data.totals.due_outstanding);
    el('hutang-overdue').textContent = rupiah(data.totals.overdue_outstanding);
    el('hutang-due-days').textContent = data.totals.due_within_days;

    // Pilihan filter supplier diisi dari ringkasan, tanpa menghilangkan pilihan aktif.
    const select = el('hutang-filter-supplier');
    select.innerHTML = '<option value="">Semua supplier</option>' + data.suppliers.map((s) =>
      `<option value="${esc(s.supplier_id)}" ${String(s.supplier_id) === String(state.supplierId) ? 'selected' : ''}>${esc(s.supplier_name)}</option>`).join('');

    if (data.suppliers.length === 0) {
      message(body, 'Tidak ada hutang yang belum lunas.', 5);
      return;
    }
    body.innerHTML = data.suppliers.map((s) => `
      <tr>
        <td class="py-3 px-4 font-semibold">${esc(s.supplier_name)} <span class="text-fg-subtle font-mono text-[10px]">${esc(s.supplier_code)}</span></td>
        <td class="py-3 px-4">${esc(s.open_purchases)}</td>
        <td class="py-3 px-4 font-black text-danger-text">${rupiah(s.total_outstanding)}</td>
        <td class="py-3 px-4">${rupiah(s.due_outstanding)}</td>
        <td class="py-3 px-4 ${Number(s.overdue_outstanding) > 0 ? 'text-danger-text font-bold' : ''}">${rupiah(s.overdue_outstanding)}</td>
      </tr>`).join('');
  } catch (error) {
    message(body, error.status === 403 ? 'Anda tidak memiliki izin untuk melihat data ini.' : `Gagal memuat ringkasan: ${esc(error.message)}`, 5);
  }
}

async function loadList() {
  const body = el('keu-hutang-table-body');
  message(body, 'Memuat data...', 7);
  const params = new URLSearchParams({ page: state.page, per_page: tablePageSize() });
  if (state.supplierId) params.set('supplier_id', state.supplierId);
  if (state.status) params.set('status', state.status);
  if (state.search) params.set('search', state.search);

  try {
    const json = await apiRequest(`/payables?${params}`);
    state.rows = json.data;
    state.meta = json.meta;
    if (state.rows.length === 0) {
      message(body, state.supplierId || state.status || state.search ? 'Tidak ada hutang yang cocok dengan filter.' : 'Tidak ada hutang yang belum lunas.', 7);
    } else {
      body.innerHTML = state.rows.map((r) => `
        <tr>
          <td class="py-3 px-4 font-mono font-bold">${esc(r.invoice_number)}</td>
          <td class="py-3 px-4 font-semibold">${esc(r.supplier?.name ?? '-')}</td>
          <td class="py-3 px-4">${rupiah(r.total)}</td>
          <td class="py-3 px-4">${rupiah(r.paid_total)}</td>
          <td class="py-3 px-4 font-black text-danger-text">${rupiah(r.outstanding)}</td>
          <td class="py-3 px-4 ${r.is_overdue ? 'text-danger-text font-bold' : 'text-fg-subtle'}">${esc(formatDate(r.due_date))}</td>
          <td class="py-3 px-4">${statusBadge(r)}</td>
          <td class="py-3 px-4 text-right whitespace-nowrap">
            <button type="button" onclick="hutangHistory(${r.id})" class="text-fg-muted hover:underline font-bold text-xs">Riwayat</button>
            ${can('payables.pay') ? `<button type="button" onclick="hutangPay(${r.id})" class="bg-accent hover:bg-accent-hover text-fg font-bold text-xs px-3 py-1.5 rounded-lg ml-2">Bayar</button>` : ''}
          </td>
        </tr>`).join('');
    }
    renderPagination();
  } catch (error) {
    message(body, error.status === 403 ? 'Anda tidak memiliki izin untuk melihat data ini.' : `Gagal memuat data: ${esc(error.message)}`, 7);
    renderServerPager(el('hutang-pagination'), null);
  }
}

function renderPagination() {
  renderServerPager(el('hutang-pagination'), state.meta, {
    noun: 'pembelian',
    onPage: (page) => { state.page = page; loadList(); },
  });
}

const refresh = () => Promise.all([loadSummary(), loadList()]);

function clearPayErrors() {
  const summary = el('hutang-pay-error');
  summary.classList.add('hidden');
  summary.textContent = '';
  document.querySelectorAll('#hutang-pay-form [data-error-for]').forEach((p) => {
    p.classList.add('hidden');
    p.textContent = '';
  });
}

function showPayErrors(error) {
  const summary = el('hutang-pay-error');
  summary.textContent = error.message;
  summary.classList.remove('hidden');
  Object.entries(error.errors || {}).forEach(([field, messages]) => {
    const p = document.querySelector(`#hutang-pay-form [data-error-for="${field}"]`);
    if (p) {
      p.textContent = messages[0];
      p.classList.remove('hidden');
    }
  });
}

function openPay(id) {
  const row = state.rows.find((r) => r.id === id);
  if (!row) return;
  state.payingId = id;
  clearPayErrors();
  el('hutang-pay-form').reset();
  el('hutang-pay-invoice').textContent = `${row.invoice_number} - ${row.supplier?.name ?? ''}`;
  el('hutang-pay-outstanding').textContent = rupiah(row.outstanding);
  el('hutang-pay-outstanding').dataset.value = row.outstanding;
  el('hutang-pay-date').value = new Date().toISOString().slice(0, 10);
  el('hutang-pay-modal').classList.remove('hidden');
  el('hutang-pay-amount').focus();
}

function closePay() {
  el('hutang-pay-modal').classList.add('hidden');
  state.payingId = null;
}

async function submitPay(event) {
  event.preventDefault();
  clearPayErrors();
  const form = new FormData(event.target);
  const body = {
    amount: (form.get('amount') ?? '').toString().trim().replace(',', '.'),
    paid_at: form.get('paid_at') || null,
    method: (form.get('method') ?? '').toString().trim(),
    reference: (form.get('reference') ?? '').toString().trim() || null,
    notes: (form.get('notes') ?? '').toString().trim() || null,
  };

  const submit = el('hutang-pay-submit');
  submit.disabled = true;
  try {
    await apiRequest(`/purchases/${state.payingId}/payments`, { method: 'POST', body: JSON.stringify(body) });
    closePay();
    await refresh();
    window.toast?.success('Pembayaran berhasil dicatat.');
  } catch (error) {
    showPayErrors(error.status === 403 ? new Error('Anda tidak memiliki izin untuk aksi ini.') : error);
  } finally {
    submit.disabled = false;
  }
}

async function openHistory(id) {
  const body = el('hutang-history-body');
  el('hutang-history-modal').classList.remove('hidden');
  el('hutang-history-title').textContent = 'Riwayat Pembayaran';
  el('hutang-history-summary').innerHTML = '';
  body.innerHTML = '<tr><td colspan="5" class="py-6 text-center text-sm text-fg-subtle">Memuat data...</td></tr>';
  try {
    const { data } = await apiRequest(`/purchases/${id}/payments`);
    const p = data.purchase;
    el('hutang-history-title').textContent = `Riwayat Pembayaran ${p.invoice_number}`;
    el('hutang-history-summary').innerHTML = `
      <div><span class="text-fg-subtle">Total</span><br><b>${rupiah(p.total)}</b></div>
      <div><span class="text-fg-subtle">Dibayar</span><br><b>${rupiah(p.paid_total)}</b></div>
      <div><span class="text-fg-subtle">Retur</span><br><b>${rupiah(p.returned_total)}</b></div>
      <div><span class="text-fg-subtle">Sisa hutang</span><br><b class="text-danger-text">${rupiah(p.outstanding)}</b></div>`;
    body.innerHTML = data.payments.length === 0
      ? '<tr><td colspan="5" class="py-6 text-center text-sm text-fg-subtle">Belum ada pembayaran.</td></tr>'
      : data.payments.map((x) => `
        <tr>
          <td class="py-2 px-3">${esc(formatDate(x.paid_at))}</td>
          <td class="py-2 px-3 font-bold">${rupiah(x.amount)}</td>
          <td class="py-2 px-3">${esc(x.method)}</td>
          <td class="py-2 px-3 text-fg-subtle">${esc(x.reference || x.notes || '-')}</td>
          <td class="py-2 px-3 text-fg-subtle">${esc(x.created_by?.name ?? '-')}</td>
        </tr>`).join('');
  } catch (error) {
    body.innerHTML = `<tr><td colspan="5" class="py-6 text-center text-sm text-danger-text">${esc(error.message)}</td></tr>`;
  }
}

function init() {
  if (!document.querySelector('[data-payables]')) return;

  const debounce = (fn, ms = 300) => {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
  };
  const apply = (key) => (e) => { state[key] = e.target.value.trim(); state.page = 1; loadList(); };

  el('hutang-filter-supplier')?.addEventListener('change', apply('supplierId'));
  el('hutang-filter-status')?.addEventListener('change', apply('status'));
  el('hutang-search')?.addEventListener('input', debounce(apply('search')));
  el('hutang-pay-form')?.addEventListener('submit', submitPay);
  el('hutang-pay-full')?.addEventListener('click', () => {
    el('hutang-pay-amount').value = el('hutang-pay-outstanding').dataset.value ?? '';
  });

  window.hutangPay = openPay;
  window.hutangClosePay = closePay;
  window.hutangHistory = openHistory;
  window.hutangCloseHistory = () => el('hutang-history-modal').classList.add('hidden');

  refresh();
}

document.addEventListener('DOMContentLoaded', init);
