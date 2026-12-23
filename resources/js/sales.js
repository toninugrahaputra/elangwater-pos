// Penjualan: hitungan keranjang, struk, serta tab Penjualan dan Keuangan di Laporan Analitis.
// Total yang sah selalu dari server; hitungan di sini hanya untuk tampilan dan pembanding.
import { apiRequest } from './api.js';
import { actionMenu } from './action-menu.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';
import { printDocument } from './print.js';
import { cashReportHtml, isCashReport } from './cash.js';
import { createDeliveryFor, deliveryLabel, today } from './deliveries.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);
export const rupiah = (value) => 'Rp ' + Number(value ?? 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

export const METHOD_LABEL = { cash: 'Tunai', qris: 'QRIS', transfer: 'Transfer' };

const TIME_ZONE = 'Asia/Jakarta';
const dateTime = (iso) => new Date(iso).toLocaleString('id-ID', { timeZone: TIME_ZONE, day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });

/** Rumus sama dengan SaleService::store(): bilangan bulat, diskon dibulatkan ke rupiah penuh. */
export function saleTotals(lines, discountPercent) {
  const subtotal = lines.reduce((sum, l) => sum + Math.round(Number(l.price) * 100) * l.qty, 0);
  const percent = Math.round(Math.min(Math.max(Number(discountPercent) || 0, 0), 100) * 100);
  const discount = Math.floor((2 * subtotal * percent + 1000000) / 2000000) * 100;
  return { percent: percent / 100, subtotal: subtotal / 100, discount: discount / 100, total: (subtotal - discount) / 100 };
}

// --- Struk ---
const amount = (value) => rupiah(value).slice(3); // tanpa "Rp", untuk kolom tabel

export function showReceipt(sale) {
  const discounted = Number(sale.discount) > 0;
  el('rec-no').textContent = sale.invoice_number;
  el('rec-date').textContent = dateTime(sale.created_at);
  el('rec-cashier').textContent = sale.cashier ?? '-';
  const customer = sale.customer?.name ?? 'Pelanggan Umum';
  const recipient = sale.delivery?.recipient_name ?? '';
  el('rec-customer').textContent = customer;
  // Alamat lengkap ada di surat jalan; penerima hanya disebut bila bukan pelanggannya sendiri.
  el('rec-recipient-row').hidden = !recipient || recipient.trim().toLowerCase() === customer.trim().toLowerCase();
  el('rec-recipient').textContent = recipient;
  el('rec-delivery-row').hidden = !sale.delivery;
  el('rec-delivery').textContent = sale.delivery?.number ?? '';
  el('rec-cancelled').hidden = sale.status !== 'cancelled';
  el('rec-items').innerHTML = sale.items.map((i) => `
    <div class="rcp-item"><span>${esc(i.name)}${i.promo_name ? ` (${esc(i.promo_name)})` : ''}</span><span>${esc(i.qty)} ${esc(i.unit ?? '')}</span><span>${amount(i.unit_price)}</span><span>${amount(i.total)}</span></div>`).join('');
  el('rec-subtotal').textContent = rupiah(sale.subtotal);
  el('rec-discount-row').hidden = !discounted;
  el('rec-discount-percent').textContent = `(${Number(sale.discount_percent)}%)`;
  el('rec-discount').textContent = `-${rupiah(sale.discount)}`;
  el('rec-total').textContent = rupiah(sale.total);
  el('rec-method').textContent = (METHOD_LABEL[sale.payment_method] ?? sale.payment_method).toUpperCase();
  el('rec-paid').textContent = rupiah(sale.paid_amount);
  el('rec-change-row').hidden = sale.payment_method !== 'cash';
  el('rec-change').textContent = rupiah(sale.change_amount);
  el('receipt-modal').classList.remove('hidden');
  fitPreview();
}

/*
 * Satu gaya untuk pratinjau dan cetak, supaya yang terlihat sama dengan yang keluar dari printer.
 * Kertas 58 mm: nama barang di baris sendiri. Kertas 80 mm: semua kolom dalam satu baris.
 */
const RECEIPT_CSS = `
  .rcp { color: #000; font: 10px/1.4 Consolas, Menlo, 'DejaVu Sans Mono', 'Courier New', monospace; overflow-wrap: anywhere; }
  .rcp * { box-sizing: border-box; margin: 0; padding: 0; }
  .rcp [hidden] { display: none !important; }
  .rcp > div { padding: 1.5mm 0; }
  .rcp > div + div { border-top: 1px dashed #000; }
  .rcp > .rcp-info { border-top: 0; padding-top: 2mm; }
  .rcp-head, .rcp-foot { text-align: center; }
  .rcp-head img { display: block; width: 100%; max-width: 34mm; height: auto; margin: 0 auto 1.5mm; }
  .rcp-bold { font-weight: 700; }
  .rcp-row { display: flex; justify-content: space-between; gap: 2mm; }
  .rcp-row > :last-child { text-align: right; }
  .rcp-meta { margin-top: 1.5mm; }
  .rcp-meta > p { display: grid; grid-template-columns: 11ch minmax(0, 1fr); column-gap: 1ch; }
  .rcp-meta > p > :first-child { display: flex; justify-content: space-between; }
  .rcp-meta > p > :first-child::after { content: ':'; }
  .rcp-total { font-size: 1.5em; font-weight: 700; }
  .rcp-total > :last-child { white-space: nowrap; }
  .rcp-item { display: grid; grid-template-columns: 1fr 1fr 1.1fr; column-gap: 1.5mm; }
  .rcp-item > :first-child { grid-column: 1 / -1; }
  .rcp-item > :nth-child(n + 3) { text-align: right; }
  #rec-items > .rcp-item { margin-top: 0.8mm; }
  .rcp-wide .rcp-item { grid-template-columns: minmax(0, 1fr) 8ch 8ch 9ch; }
  .rcp-wide .rcp-item > :first-child { grid-column: auto; }`;

const RECEIPT_MARGIN = 5; // mm, kiri dan kanan
const paperWidth = () => Number(el('receipt-paper').dataset.widthMm) || 80;
const isWide = () => paperWidth() >= 70;

/** Pratinjau memakai lebar isi yang sama dengan kertasnya, lalu diperbesar agar mudah dibaca. */
function fitPreview() {
  if (!el('receipt-style')) {
    const style = document.createElement('style');
    style.id = 'receipt-style';
    style.textContent = RECEIPT_CSS;
    document.head.append(style);
  }
  const paper = el('receipt-paper');
  const content = paper.querySelector('.rcp');
  const mm = paperWidth() - RECEIPT_MARGIN * 2;
  const room = paper.clientWidth - 32; // padding p-4
  paper.classList.toggle('rcp-wide', isWide());
  content.style.width = `${mm}mm`;
  content.style.flexShrink = '0';
  content.style.zoom = room > 0 ? String(Math.min(room / (mm * 96 / 25.4), 1.6)) : '1';
}

/*
 * Struk dicetak dari iframe berisi kertas struk saja, supaya ukuran halamannya bukan A4.
 * @page tidak mengenal tinggi otomatis bila lebarnya ditentukan, jadi tinggi isi diukur dulu.
 */
window.printReceipt = () => {
  const paper = el('receipt-paper');
  const width = paperWidth();
  printDocument({
    title: el('rec-no').textContent,
    css: `body { margin: 0; padding: 3mm ${RECEIPT_MARGIN}mm; background: #fff; }${RECEIPT_CSS}`,
    html: `<div class="${isWide() ? 'rcp-wide' : ''}"><div class="rcp">${paper.querySelector('.rcp').innerHTML}</div></div>`,
    width: `${width}mm`,
    // Tinggi minimal sedikit di atas lebar: halaman yang lebih pendek dari lebarnya dianggap lanskap.
    pageRule: (px) => `@page { size: ${width}mm ${Math.max(Math.ceil(px * 25.4 / 96) + 2, width + 1)}mm; margin: 0; }`,
  });
};

// --- Laporan > Penjualan: riwayat transaksi dan rekap ---
const state = { page: 1, search: '', status: '', method: '', from: '', to: '', rows: [], request: 0 };

const message = (text) => {
  el('sales-table-body').innerHTML = `<tr><td colspan="7" class="py-8 text-center text-sm text-fg-subtle">${esc(text)}</td></tr>`;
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
        <td class="py-3 px-4 font-mono font-bold">${esc(s.invoice_number)}<br><span class="font-sans font-medium text-fg-subtle">${esc(dateTime(s.created_at))}</span></td>
        <td class="py-3 px-4">${esc(s.cashier ?? '-')}</td>
        <td class="py-3 px-4 text-fg-muted">${s.customer ? `<p class="font-bold text-fg">${esc(s.customer.name)}</p>` : ''}${s.items.map((i) => `${esc(i.name)} (${esc(i.qty)})`).join(', ')}</td>
        <td class="py-3 px-4">${esc(METHOD_LABEL[s.payment_method] ?? s.payment_method)}</td>
        <td class="py-3 px-4 font-bold whitespace-nowrap ${cancelled ? 'line-through text-fg-subtle' : ''}">${rupiah(s.total)}</td>
        <td class="py-3 px-4">${cancelled
    ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-danger-soft text-danger-text">Dibatalkan</span><p class="text-fg-subtle mt-1">${esc(s.cancel_reason ?? '')} (${esc(s.cancelled_by ?? '-')})</p>`
    : '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-success-soft text-success-text">Selesai</span>'}${s.delivery ? `<p class="mt-1"><a href="/distribusi/do?search=${encodeURIComponent(s.delivery.number)}" class="text-accent-text hover:underline font-bold">DO: ${esc(deliveryLabel(s.delivery.status))}</a></p>` : ''}</td>
        <td class="py-3 px-4 text-right whitespace-nowrap">
          <button type="button" data-receipt="${s.id}" class="text-accent-text hover:underline font-bold text-xs">Struk</button>
          ${actionMenu(`sale-menu-${s.id}`, s.invoice_number, [
    !s.delivery && !cancelled && can('sales.create') && { text: 'Buat DO', attr: `data-delivery="${s.id}"` },
    !cancelled && can('sales.delete') && { text: 'Batalkan', attr: `data-cancel="${s.id}"`, danger: true },
  ])}
        </td>
      </tr>`;
  }).join('');
}

const range = () => ({ date_from: state.from, date_to: state.to });

async function loadSummary() {
  const current = JSON.stringify(range());
  try {
    const { data } = await apiRequest(`/sales/summary?${new URLSearchParams(range())}`);
    if (current === JSON.stringify(range())) renderSummary(data);
  } catch (error) {
    toast.error(`Rekap gagal dimuat: ${error.message}`);
  }
}

async function loadHistory() {
  const request = ++state.request;
  message('Memuat data...');
  const params = new URLSearchParams({ ...range(), page: state.page, per_page: tablePageSize() });
  if (state.search) params.set('search', state.search);
  if (state.status) params.set('status', state.status);
  if (state.method) params.set('payment_method', state.method);
  try {
    const list = await apiRequest(`/sales?${params}`);
    if (request !== state.request) return; // filter sudah diganti lagi
    state.rows = list.data;
    if (state.rows.length) renderRows();
    else message(state.search || state.status || state.method ? 'Tidak ada transaksi yang cocok.' : 'Belum ada penjualan di tanggal ini.');
    renderServerPager(el('sales-pagination'), list.meta, { noun: 'transaksi', onPage: (page) => { state.page = page; loadHistory(); } });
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
  loadHistory();
  loadSummary();
}

// --- Statistik ---
const TYPES = {
  'penjualan-harian': 'daily', 'penjualan-bulanan': 'monthly', 'penjualan-tahunan': 'yearly',
  'penjualan-sku': 'sku', 'penjualan-kategori': 'category', 'penjualan-brand': 'brand',
  'penjualan-customer': 'customer', 'produk-terlaris': 'top', 'produk-kurang-laku': 'slow',
  pendapatan: 'daily', 'laba-kotor': 'daily',
};
const PERIODS = ['daily', 'monthly', 'yearly'];

/** Rentang awal yang masuk akal per jenis laporan; tetap bisa diubah lewat filter tanggal. */
function defaultRange(type) {
  const now = today();
  if (type === 'riwayat') return [now, now];
  if (type === 'monthly') return [`${now.slice(0, 4)}-01-01`, now];
  if (type === 'yearly') return [`${Number(now.slice(0, 4)) - 4}-01-01`, now];
  return [`${now.slice(0, 8)}01`, now];
}
const rangeGroup = (type) => (['riwayat', 'monthly', 'yearly'].includes(type) ? type : 'month');

const periodLabel = (label) => {
  if (label.length === 4) return label;
  const date = new Date(`${label.length === 7 ? `${label}-01` : label}T00:00:00`);
  return date.toLocaleDateString('id-ID', label.length === 7 ? { month: 'long', year: 'numeric' } : { day: 'numeric', month: 'short', year: 'numeric' });
};
const rowLabel = (type, r) => (PERIODS.includes(type) ? periodLabel(r.label) : r.label);
const notice = (text) => `<div class="py-10 text-center text-sm text-fg-subtle">${esc(text)}</div>`;
const count = (n) => Number(n).toLocaleString('id-ID');

const COLUMNS = {
  count: ['Transaksi', count], qty: ['Terjual', count], discount: ['Diskon', rupiah],
  revenue: ['Omzet', rupiah], cost: ['Harga beli', rupiah], profit: ['Laba kotor', rupiah],
};

function reportTable(type, rows, columns, limited) {
  const product = ['sku', 'top', 'slow'].includes(type);
  const first = PERIODS.includes(type) ? 'Periode' : { category: 'Kategori', brand: 'Brand', customer: 'Pelanggan' }[type] ?? 'Produk';
  const sum = (key) => rows.reduce((total, r) => total + Math.round(Number(r[key]) * 100), 0) / 100;
  const cell = (key, value, strong = '') => `<td class="py-2.5 px-3 text-right tabular-nums whitespace-nowrap ${strong}">${COLUMNS[key][1](value)}</td>`;
  return `
    <table class="w-full min-w-[560px] text-left border-collapse text-xs">
      <thead><tr class="border-b border-line font-bold text-fg-subtle bg-canvas/40">
        <th class="py-2.5 px-3">${first}</th>${columns.map((c) => `<th class="py-2.5 px-3 text-right">${COLUMNS[c][0]}</th>`).join('')}
      </tr></thead>
      <tbody>${rows.map((r) => `<tr class="border-b border-canvas/50">
        <td class="py-2.5 px-3 font-bold">${esc(rowLabel(type, r))}${product ? `<p class="font-mono font-medium text-fg-subtle">${esc(r.sku ?? '')}</p>` : ''}</td>${columns.map((c) => cell(c, r[c])).join('')}
      </tr>`).join('')}</tbody>
      ${limited ? '' : `<tfoot><tr class="border-t border-line bg-canvas/40"><td class="py-2.5 px-3 font-bold">Total</td>${columns.map((c) => cell(c, sum(c), 'font-bold')).join('')}</tr></tfoot>`}
    </table>`;
}

let chart = null;
function renderChart(type, rows) {
  chart?.destroy();
  chart = null;
  // Nama produk panjang: batang mendatar dan hanya 10 teratas. Daftar lengkap ada di tabel.
  const horizontal = !PERIODS.includes(type);
  const shown = horizontal ? rows.slice(0, 10) : rows;
  const byQty = type === 'top';
  const visible = type !== 'slow' && shown.some((r) => Number(r.revenue) > 0) && typeof window.Chart === 'function';
  el('sales-chart-box').hidden = !visible;
  if (!visible) return;
  const format = byQty ? count : rupiah;
  const css = getComputedStyle(document.documentElement);
  const valueAxis = { beginAtZero: true, ticks: { callback: (v) => format(v), maxTicksLimit: 6 } };
  const labelAxis = { grid: { display: false } };
  chart = new window.Chart(el('reportSalesChart'), {
    type: 'bar',
    data: {
      labels: shown.map((r) => rowLabel(type, r)),
      datasets: [{ data: shown.map((r) => Number(byQty ? r.qty : r.revenue)), backgroundColor: css.getPropertyValue('--color-accent').trim() || '#ebc67d', borderRadius: 4, maxBarThickness: 36 }],
    },
    options: {
      indexAxis: horizontal ? 'y' : 'x',
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => `${byQty ? 'Terjual' : 'Omzet'}: ${format(c.raw)}` } } },
      scales: horizontal ? { x: valueAxis, y: labelAxis } : { x: labelAxis, y: valueAxis },
    },
  });
}

async function fetchReport(type, from, to) {
  return (await apiRequest(`/sales/report?${new URLSearchParams({ type, date_from: from, date_to: to })}`)).data.rows;
}

const sales = { report: 'riwayat', group: null, request: 0 };
async function loadSales() {
  const isHistory = sales.report === 'riwayat';
  const type = TYPES[sales.report];
  const request = ++sales.request;
  el('sales-history').hidden = !isHistory;
  el('sales-report').hidden = isHistory;
  loadSummary();
  if (isHistory) { loadHistory(); return; }

  const box = el('table-rep-sales-container');
  box.innerHTML = notice('Memuat data...');
  try {
    const rows = await fetchReport(type, state.from, state.to);
    if (request !== sales.request) return;
    renderChart(type, rows);
    const empty = type !== 'slow' && !rows.some((r) => r.qty > 0);
    box.innerHTML = empty ? notice('Belum ada penjualan di rentang tanggal ini.')
      : reportTable(type, rows, PERIODS.includes(type) ? ['count', 'qty', 'discount', 'revenue'] : type === 'customer' ? ['count', 'qty', 'revenue'] : ['qty', 'revenue'], type === 'top' || type === 'slow');
  } catch (error) {
    if (request !== sales.request) return;
    el('sales-chart-box').hidden = true;
    box.innerHTML = notice(`Gagal memuat laporan: ${error.message}`);
  }
}

const finance = { report: 'pendapatan', from: '', to: '', request: 0 };
async function loadFinance() {
  const request = ++finance.request;
  const box = el('table-rep-fin-container');
  const type = TYPES[finance.report];
  box.innerHTML = notice('Memuat data...');
  try {
    if (isCashReport(finance.report)) {
      const html = await cashReportHtml(finance.report, finance.from, finance.to);
      if (request === finance.request) box.innerHTML = html || notice('Belum ada transaksi kas di rentang tanggal ini.');
      return;
    }
    const rows = await fetchReport(type, finance.from, finance.to);
    if (request !== finance.request) return;
    const profit = finance.report === 'laba-kotor';
    box.innerHTML = !rows.some((r) => r.qty > 0) ? notice('Belum ada penjualan di rentang tanggal ini.')
      : reportTable(type, rows, profit ? ['revenue', 'cost', 'profit'] : ['count', 'discount', 'revenue'], false)
        + (profit ? '<p class="text-xs text-fg-subtle mt-3">Laba kotor = omzet setelah diskon dikurangi harga beli saat barang terjual. Biaya operasional dihitung di laporan Laba Bersih.</p>' : '');
  } catch (error) {
    if (request === finance.request) box.innerHTML = notice(`Gagal memuat laporan: ${error.message}`);
  }
}

/** Dipanggil halaman Laporan saat tab atau jenis laporan diganti. */
window.salesReport = {
  load(category, report) {
    if (category === 'keuangan') {
      finance.report = report;
      loadFinance();
      return;
    }
    const group = rangeGroup(TYPES[report] ?? report);
    if (group !== sales.group) {
      [state.from, state.to] = defaultRange(TYPES[report] ?? report);
      el('sales-from').value = state.from;
      el('sales-to').value = state.to;
      sales.group = group;
    }
    sales.report = report;
    state.page = 1;
    loadSales();
  },
};

/** Dua input tanggal; bila terbalik, tanggal lainnya ikut disesuaikan. */
function bindRange(prefix, target, reload) {
  ['from', 'to'].forEach((key) => el(`${prefix}-${key}`).addEventListener('change', (e) => {
    target[key] = e.target.value || today();
    const other = key === 'from' ? 'to' : 'from';
    if (target.from > target.to) target[other] = target[key];
    el(`${prefix}-from`).value = target.from;
    el(`${prefix}-to`).value = target.to;
    reload();
  }));
}

function init() {
  if (!el('sales-history')) return;
  const reload = () => { state.page = 1; loadHistory(); };
  bindRange('sales', state, () => { state.page = 1; loadSales(); });
  [finance.from, finance.to] = defaultRange('daily');
  el('fin-from').value = finance.from;
  el('fin-to').value = finance.to;
  bindRange('fin', finance, loadFinance);

  el('sales-status').addEventListener('change', (e) => { state.status = e.target.value; reload(); });
  el('sales-method').addEventListener('change', (e) => { state.method = e.target.value; reload(); });
  let timer;
  el('sales-search').addEventListener('input', (e) => {
    clearTimeout(timer);
    timer = setTimeout(() => { state.search = e.target.value.trim(); reload(); }, 300);
  });
  el('sales-table-body').addEventListener('click', (e) => {
    const button = e.target.closest('button[data-receipt], button[data-cancel], button[data-delivery]');
    if (!button) return;
    const { receipt, cancel, delivery } = button.dataset;
    const sale = state.rows.find((s) => String(s.id) === (receipt ?? cancel ?? delivery));
    if (receipt) showReceipt(sale);
    else if (cancel) cancelSale(sale);
    else createDeliveryFor(sale).then((created) => { if (created) loadHistory(); });
  });
}

document.addEventListener('DOMContentLoaded', init);
