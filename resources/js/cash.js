// Halaman Kas Masuk & Keluar, serta laporan arus kas, pengeluaran, dan laba bersih.
import { apiRequest } from './api.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';
import { today } from './deliveries.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);
const rupiah = (value) => {
  const n = Number(value) || 0;
  return `${n < 0 ? '-' : ''}Rp ${Math.abs(n).toLocaleString('id-ID')}`;
};
const dateLabel = (date) => new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const ACCOUNTS = { cash: 'Tunai', bank: 'Bank' };

/* ---------- Laporan (dipanggil sales.js) ---------- */

const REPORTS = { 'arus-kas': 'cashflow', pengeluaran: 'expense', 'laba-bersih': 'profit' };
export const isCashReport = (report) => report in REPORTS;

const table = (heads, body, foot = '') => `
  <table class="w-full min-w-[480px] text-left border-collapse text-xs">
    <thead><tr class="border-b border-line font-bold text-fg-subtle bg-canvas/40">${heads.map((h, i) => `<th class="py-2.5 px-3 ${i ? 'text-right' : ''}">${h}</th>`).join('')}</tr></thead>
    <tbody>${body}</tbody>${foot}
  </table>`;
const line = (cells, strong = false) => `<tr class="border-b border-canvas/50 ${strong ? 'bg-canvas/40 font-bold' : ''}">${cells.map((c, i) => `<td class="py-2.5 px-3 ${i ? 'text-right tabular-nums whitespace-nowrap' : 'font-bold'}">${c}</td>`).join('')}</tr>`;
// Di tfoot supaya tetap tampil di setiap halaman pagination.
const total = (cells) => `<tfoot>${line(cells, true)}</tfoot>`;
const note = (text) => `<p class="text-xs text-fg-subtle mt-3">${text}</p>`;
const sum = (rows, key) => rows.reduce((cents, r) => cents + Math.round(Number(r[key]) * 100), 0) / 100;

export async function cashReportHtml(report, from, to) {
  const type = REPORTS[report];
  const rows = (await apiRequest(`/cash-transactions/report?${new URLSearchParams({ type, date_from: from, date_to: to })}`)).data;
  if (type === 'profit') {
    return table(['Keterangan', 'Jumlah'], rows.map((r) => line([esc(r.label), rupiah(r.total)], r.strong)).join(''))
      + note('Pembayaran supplier tidak dikurangkan lagi karena harga beli sudah dihitung saat barang terjual. Modal, saldo awal, dan pengambilan pemilik juga tidak dihitung.');
  }
  if (!rows.length) return '';
  if (type === 'expense') {
    return table(['Kategori', 'Catatan', 'Jumlah'], rows.map((r) => line([esc(r.label), r.count, rupiah(r.total)])).join(''),
      total(['Total', sum(rows, 'count'), rupiah(sum(rows, 'total'))]));
  }
  return table(['Tanggal', 'Masuk', 'Keluar', 'Selisih'], rows.map((r) => line([dateLabel(r.label), rupiah(r.in), rupiah(r.out), rupiah(r.net)])).join(''),
    total(['Total', rupiah(sum(rows, 'in')), rupiah(sum(rows, 'out')), rupiah(sum(rows, 'net'))]))
    + note('Gabungan tunai dan bank. Pindah saldo tidak dihitung.');
}

/* ---------- Halaman kas ---------- */

const state = { page: 1, request: 0 };
const FILTERS = ['type', 'account', 'category'];

function renderBalances(balances) {
  Object.entries(balances).forEach(([account, b]) => {
    const closing = el(`cash-${account}-closing`);
    closing.textContent = rupiah(b.closing);
    closing.classList.toggle('text-danger-text', Number(b.closing) < 0);
    el(`cash-${account}-detail`).textContent = `Awal ${rupiah(b.opening)}, masuk ${rupiah(b.in)}, keluar ${rupiah(b.out)}`;
  });
}

function rowHtml(r) {
  const incoming = r.type === 'in';
  const color = r.cancelled ? 'text-fg-subtle line-through' : incoming ? 'text-success-text' : 'text-danger-text';
  return `
    <tr>
      <td class="py-3 px-4 whitespace-nowrap">${esc(dateLabel(r.date))}</td>
      <td class="py-3 px-4 font-mono font-bold whitespace-nowrap">${esc(r.number)}</td>
      <td class="py-3 px-4"><span class="font-bold">${esc(r.category)}</span>${r.description ? `<p class="text-fg-muted">${esc(r.description)}</p>` : ''}${r.cancelled ? `<p class="text-danger-text">Dibatalkan: ${esc(r.cancel_reason)}</p>` : ''}</td>
      <td class="py-3 px-4">${ACCOUNTS[r.account]}</td>
      <td class="py-3 px-4 text-fg-muted">${esc(r.user)}</td>
      <td class="py-3 px-4 text-right font-bold tabular-nums whitespace-nowrap ${color}">${incoming ? '+' : '-'}${rupiah(r.amount)}</td>
      <td class="py-3 px-4 text-right">${r.manual_id && !r.cancelled && can('cash-transactions.delete') ? `<button type="button" data-cancel="${r.manual_id}" data-number="${esc(r.number)}" class="text-danger-text hover:underline font-bold text-xs">Batalkan</button>` : ''}</td>
    </tr>`;
}

async function load() {
  const request = ++state.request;
  const params = new URLSearchParams({ page: state.page, per_page: tablePageSize(), date_from: el('cash-from').value, date_to: el('cash-to').value });
  FILTERS.forEach((key) => { if (el(`cash-${key}`).value) params.set(key, el(`cash-${key}`).value); });
  const body = el('cash-table-body');
  try {
    const json = await apiRequest(`/cash-transactions?${params}`);
    if (request !== state.request) return;
    renderBalances(json.balances);
    body.innerHTML = json.data.map(rowHtml).join('') || '<tr><td colspan="7" class="py-10 text-center text-sm text-fg-subtle">Tidak ada transaksi pada pilihan ini.</td></tr>';
    renderServerPager(el('cash-pagination'), json.meta, { noun: 'transaksi', onPage: (page) => { state.page = page; load(); } });
  } catch (error) {
    if (request !== state.request) return;
    body.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-sm text-danger-text">Gagal memuat data: ${esc(error.message)}</td></tr>`;
    renderServerPager(el('cash-pagination'), null);
  }
}

async function record(type) {
  const categories = JSON.parse(document.querySelector('[data-cash]').dataset.categories)[type];
  const transfer = type === 'transfer';
  const saved = await Dialog.form({
    title: { in: 'Catat Kas Masuk', out: 'Catat Kas Keluar', transfer: 'Pindah Saldo' }[type],
    description: transfer ? 'Misalnya setor uang laci ke bank.' : 'Penjualan dan pembayaran supplier sudah tercatat otomatis, jangan dicatat lagi di sini.',
    fields: [
      transfer
        ? { name: 'account', label: 'Arah', type: 'select', required: true, options: [{ value: 'cash', label: 'Tunai ke Bank' }, { value: 'bank', label: 'Bank ke Tunai' }] }
        : { name: 'category', label: 'Kategori', type: 'select', required: true, options: Object.entries(categories).map(([value, label]) => ({ value, label })) },
      ...(transfer ? [] : [{ name: 'account', label: type === 'in' ? 'Masuk ke' : 'Dibayar dari', type: 'select', required: true, options: Object.entries(ACCOUNTS).map(([value, label]) => ({ value, label })) }]),
      { name: 'amount', label: 'Jumlah (Rp)', type: 'number', required: true, min: 1, step: 'any' },
      { name: 'transaction_date', label: 'Tanggal', type: 'date', required: true, max: today() },
      { name: 'description', label: 'Keterangan', maxlength: 255, placeholder: 'Opsional' },
    ],
    values: { transaction_date: today() },
    onSubmit: async (values) => (await apiRequest('/cash-transactions', { method: 'POST', body: JSON.stringify({ ...values, type }) })).data,
  });
  if (!saved) return;
  toast.success(`${saved.cash_number} tersimpan.`, 'Kas Dicatat');
  state.page = 1;
  load();
}

async function cancel(id, number) {
  const done = await Dialog.form({
    title: `Batalkan ${number}`,
    description: 'Catatannya tetap terlihat, tapi tidak dihitung lagi.',
    submitLabel: 'Batalkan Catatan',
    fields: [{ name: 'reason', label: 'Alasan', type: 'textarea', required: true, maxlength: 255 }],
    onSubmit: async (values) => (await apiRequest(`/cash-transactions/${id}/cancel`, { method: 'POST', body: JSON.stringify(values) })).data,
  });
  if (!done) return;
  toast.success(`${number} dibatalkan.`);
  load();
}

function init() {
  if (!document.querySelector('[data-cash]')) return;
  el('cash-to').value = today();
  el('cash-from').value = `${today().slice(0, 8)}01`;
  const reload = () => { state.page = 1; load(); };
  ['from', 'to'].forEach((key) => el(`cash-${key}`).addEventListener('change', (e) => {
    if (!e.target.value) e.target.value = today();
    if (el('cash-from').value > el('cash-to').value) el(key === 'from' ? 'cash-to' : 'cash-from').value = e.target.value;
    reload();
  }));
  FILTERS.forEach((key) => el(`cash-${key}`).addEventListener('change', reload));
  document.querySelectorAll('[data-cash-new]').forEach((b) => b.addEventListener('click', () => record(b.dataset.cashNew)));
  el('cash-table-body').addEventListener('click', (e) => {
    const b = e.target.closest('[data-cancel]');
    if (b) cancel(b.dataset.cancel, b.dataset.number);
  });
  load();
}

document.addEventListener('DOMContentLoaded', init);
