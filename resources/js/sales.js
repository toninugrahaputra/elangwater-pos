// Penjualan: hitungan keranjang, struk, dan halaman riwayat + rekap harian.
// Total yang sah selalu dari server; hitungan di sini hanya untuk tampilan dan pembanding.
import { apiRequest } from './api.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);
export const rupiah = (value) => 'Rp ' + Number(value ?? 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

export const METHOD_LABEL = { cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer' };

const TIME_ZONE = 'Asia/Jakarta';
const dateTime = (iso) => new Date(iso).toLocaleString('id-ID', { timeZone: TIME_ZONE, day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const today = () => new Date().toLocaleDateString('en-CA', { timeZone: TIME_ZONE }); // YYYY-MM-DD

/** Rumus sama dengan SaleService::store(): bilangan bulat, diskon dibulatkan ke rupiah penuh. */
export function saleTotals(lines, discountPercent) {
  const subtotal = lines.reduce((sum, l) => sum + Math.round(Number(l.price) * 100) * l.qty, 0);
  const percent = Math.round(Math.min(Math.max(Number(discountPercent) || 0, 0), 100) * 100);
  const discount = Math.floor((2 * subtotal * percent + 1000000) / 2000000) * 100;
  return { percent: percent / 100, subtotal: subtotal / 100, discount: discount / 100, total: (subtotal - discount) / 100 };
}

// --- Struk ---
export function showReceipt(sale) {
  el('rec-no').textContent = sale.invoice_number;
  el('rec-date').textContent = dateTime(sale.created_at);
  el('rec-cashier').textContent = sale.cashier ?? '-';
  el('rec-customer').textContent = 'Pelanggan Umum';
  el('rec-method').textContent = METHOD_LABEL[sale.payment_method] ?? sale.payment_method;
  el('rec-cancelled').hidden = sale.status !== 'cancelled';
  el('rec-items').innerHTML = sale.items.map((i) => `
    <div>
      <p>${esc(i.name)}</p>
      <div class="flex justify-between"><span>${esc(i.qty)} ${esc(i.unit ?? '')} x ${rupiah(i.unit_price)}</span><span>${rupiah(i.total)}</span></div>
    </div>`).join('');
  el('rec-subtotal').textContent = rupiah(sale.subtotal);
  el('rec-discount').textContent = Number(sale.discount) > 0 ? `-${rupiah(sale.discount)} (${Number(sale.discount_percent)}%)` : rupiah(0);
  el('rec-total').textContent = rupiah(sale.total);
  el('rec-paid').textContent = rupiah(sale.paid_amount);
  el('rec-change').textContent = rupiah(sale.change_amount);
  el('receipt-modal').classList.remove('hidden');
}

// --- Halaman Penjualan ---
const state = { page: 1, search: '', status: '', method: '', from: '', to: '', rows: [], request: 0 };

const message = (text) => {
  el('sales-table-body').innerHTML = `<tr><td colspan="7" class="py-8 text-center text-sm text-zinc-500">${esc(text)}</td></tr>`;
};

function renderSummary(s) {
  const set = (id, text) => { el(id).textContent = text; };
  set('recap-total', rupiah(s.total));
  set('recap-count', `${s.count} transaksi`);
  Object.keys(METHOD_LABEL).forEach((m) => {
    set(`recap-${m}`, rupiah(s.methods[m].total));
    set(`recap-${m}-count`, `${s.methods[m].count} transaksi`);
  });
  set('recap-discount', rupiah(s.discount));
  set('recap-cancelled', `${s.cancelled.count} transaksi, ${rupiah(s.cancelled.total)}`);
}

function renderRows() {
  el('sales-table-body').innerHTML = state.rows.map((s) => {
    const cancelled = s.status === 'cancelled';
    return `
      <tr>
        <td class="py-3 px-4 font-mono font-bold">${esc(s.invoice_number)}<br><span class="font-sans font-medium text-zinc-500">${esc(dateTime(s.created_at))}</span></td>
        <td class="py-3 px-4">${esc(s.cashier ?? '-')}</td>
        <td class="py-3 px-4 text-zinc-600">${s.items.map((i) => `${esc(i.name)} (${esc(i.qty)})`).join(', ')}</td>
        <td class="py-3 px-4">${esc(METHOD_LABEL[s.payment_method] ?? s.payment_method)}</td>
        <td class="py-3 px-4 font-bold whitespace-nowrap ${cancelled ? 'line-through text-zinc-400' : ''}">${rupiah(s.total)}</td>
        <td class="py-3 px-4">${cancelled
    ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">Dibatalkan</span><p class="text-zinc-500 mt-1">${esc(s.cancel_reason ?? '')} (${esc(s.cancelled_by ?? '-')})</p>`
    : '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700">Selesai</span>'}</td>
        <td class="py-3 px-4 text-right whitespace-nowrap">
          <button type="button" data-receipt="${s.id}" class="text-primary-dark hover:underline font-bold text-xs">Struk</button>
          ${!cancelled && can('sales.delete') ? `<button type="button" data-cancel="${s.id}" class="text-red-500 hover:text-red-700 font-bold text-xs ml-3">Batalkan</button>` : ''}
        </td>
      </tr>`;
  }).join('');
}

async function load() {
  const request = ++state.request;
  message('Memuat data...');
  const range = { date_from: state.from, date_to: state.to };
  const params = new URLSearchParams({ ...range, page: state.page, per_page: tablePageSize() });
  if (state.search) params.set('search', state.search);
  if (state.status) params.set('status', state.status);
  if (state.method) params.set('payment_method', state.method);
  try {
    const [list, recap] = await Promise.all([
      apiRequest(`/sales?${params}`),
      apiRequest(`/sales/summary?${new URLSearchParams(range)}`),
    ]);
    if (request !== state.request) return; // filter sudah diganti lagi
    state.rows = list.data;
    renderSummary(recap.data);
    if (state.rows.length) renderRows();
    else message(state.search || state.status || state.method ? 'Tidak ada transaksi yang cocok.' : 'Belum ada penjualan di tanggal ini.');
    renderServerPager(el('sales-pagination'), list.meta, { noun: 'transaksi', onPage: (page) => { state.page = page; load(); } });
  } catch (error) {
    if (request !== state.request) return;
    message(`Gagal memuat data: ${error.message}`);
    renderServerPager(el('sales-pagination'), null);
  }
}

async function cancelSale(sale) {
  const result = await Dialog.form({
    title: `Batalkan ${sale.invoice_number}?`,
    description: `Stok ${sale.items.length} barang dikembalikan dan ${rupiah(sale.total)} dikeluarkan dari rekap. Tindakan ini tidak bisa diurungkan.`,
    submitLabel: 'Batalkan Transaksi',
    cancelLabel: 'Kembali',
    fields: [{ name: 'reason', label: 'Alasan pembatalan', type: 'textarea', required: true, placeholder: 'Contoh: salah input jumlah' }],
    onSubmit: (values) => apiRequest(`/sales/${sale.id}/cancel`, { method: 'POST', body: JSON.stringify({ reason: values.reason }) }),
  });
  if (!result) return;
  toast.success(`${sale.invoice_number} dibatalkan dan stok dikembalikan.`);
  load();
}

function init() {
  const dashboard = el('dash-sales-summary');
  if (dashboard && can('sales.index')) {
    apiRequest('/sales/summary').then(({ data }) => {
      dashboard.textContent = rupiah(data.total);
      el('dash-sales-sub').textContent = `${data.count} transaksi hari ini`;
    }).catch(() => { el('dash-sales-sub').textContent = 'Gagal memuat penjualan'; });
  } else if (dashboard) {
    el('dash-sales-sub').textContent = 'Hanya untuk admin toko';
  }

  if (!document.querySelector('[data-sales]')) return;
  state.from = state.to = el('sales-from').value = el('sales-to').value = today();
  const reload = () => { state.page = 1; load(); };

  el('sales-from').addEventListener('change', (e) => {
    state.from = e.target.value || today();
    if (state.to < state.from) state.to = el('sales-to').value = state.from;
    reload();
  });
  el('sales-to').addEventListener('change', (e) => {
    state.to = e.target.value || today();
    if (state.from > state.to) state.from = el('sales-from').value = state.to;
    reload();
  });
  el('sales-status').addEventListener('change', (e) => { state.status = e.target.value; reload(); });
  el('sales-method').addEventListener('change', (e) => { state.method = e.target.value; reload(); });
  let timer;
  el('sales-search').addEventListener('input', (e) => {
    clearTimeout(timer);
    timer = setTimeout(() => { state.search = e.target.value.trim(); reload(); }, 300);
  });
  el('sales-table-body').addEventListener('click', (e) => {
    const button = e.target.closest('button[data-receipt], button[data-cancel]');
    if (!button) return;
    const sale = state.rows.find((s) => String(s.id) === (button.dataset.receipt ?? button.dataset.cancel));
    if (button.dataset.receipt) showReceipt(sale); else cancelSale(sale);
  });
  load();
}

document.addEventListener('DOMContentLoaded', init);
