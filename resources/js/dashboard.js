// Dashboard. Server yang menentukan kartu dan tabel sesuai role, jadi halaman ini
// tidak pernah meminta data yang tidak boleh dilihat pengguna.
import { apiRequest } from './api.js';
import { esc } from './dialog.js';
import { METHOD_LABEL, rupiah } from './sales.js';
import { clearLoading, showEmpty, showFetchError, showLoading } from './ui-states.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);

const TONES = {
  green: 'bg-green-50 text-green-600',
  blue: 'bg-blue-50 text-blue-600',
  orange: 'bg-orange-50 text-orange-600',
  red: 'bg-red-50 text-red-600',
};

const time = (iso) => new Date(iso).toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit' });

function cardHtml(card) {
  const tag = card.href ? 'a' : 'div';
  return `
    <${tag} ${card.href ? `href="${esc(card.href)}"` : ''} data-card="${esc(card.key)}" class="block bg-white border border-cream-dark p-6 rounded-2xl shadow ${card.href ? 'hover:shadow-lg transition-shadow' : ''}">
      <div class="flex items-center justify-between gap-3 mb-4">
        <span class="text-xs font-bold text-zinc-500 uppercase tracking-wider">${esc(card.label)}</span>
        <div class="w-9 h-9 shrink-0 rounded-lg flex items-center justify-center ${TONES[card.tone] ?? TONES.blue}">
          <i data-lucide="${esc(card.icon)}" class="w-5 h-5"></i>
        </div>
      </div>
      <p class="text-2xl font-extrabold tabular-nums ${card.tone === 'red' ? 'text-red-600' : ''}">${esc(card.value)}</p>
      <p class="text-xs text-zinc-500 font-medium mt-2">${esc(card.sub)}</p>
    </${tag}>`;
}

function renderLowStock(rows) {
  const body = el('dash-min-stock-table-body');
  clearLoading(body);
  if (!rows.length) {
    showEmpty(body, { icon: 'check-circle', title: 'Semua stok aman', text: 'Tidak ada produk yang mencapai stok minimum.' });
    return;
  }
  const canOrder = can('purchases.create');
  body.innerHTML = rows.map((r) => `
    <tr>
      <td class="py-3 px-5 font-bold">${esc(r.name)}<p class="text-[10px] text-zinc-500 font-medium">${esc(r.sku)}</p></td>
      <td class="py-3 px-5 text-zinc-500">${esc(r.warehouse)}</td>
      <td class="py-3 px-5 font-extrabold text-sm tabular-nums">${r.quantity} ${esc(r.unit)}</td>
      <td class="py-3 px-5 text-zinc-500 tabular-nums">${r.minimum_stock} ${esc(r.unit)}</td>
      <td class="py-3 px-5"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${r.quantity <= 0 ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-800'}">${r.quantity <= 0 ? 'Habis' : 'Menipis'}</span></td>
      ${canOrder ? '<td class="py-3 px-5 text-right"><a href="/pembelian/po/buat" class="bg-primary hover:bg-primary-dark font-bold text-[10px] px-2 py-1 rounded inline-block">Buat PO</a></td>' : ''}
    </tr>`).join('');
}

function renderMySales(rows) {
  const body = el('dash-my-sales-body');
  if (!rows.length) {
    showEmpty(body, { icon: 'shopping-cart', title: 'Belum ada transaksi hari ini', text: 'Transaksi yang kamu buat akan tampil di sini.' });
    return;
  }
  body.innerHTML = rows.map((s) => `
    <tr>
      <td class="py-3 px-5 font-mono font-bold">${esc(s.invoice_number)}</td>
      <td class="py-3 px-5 text-zinc-500 tabular-nums">${time(s.created_at)}</td>
      <td class="py-3 px-5">${esc(s.customer)}</td>
      <td class="py-3 px-5 text-zinc-500">${esc(METHOD_LABEL[s.payment_method] ?? s.payment_method)}</td>
      <td class="py-3 px-5 text-right font-bold tabular-nums">${s.status === 'cancelled' ? `<span class="line-through text-zinc-500">${rupiah(s.total)}</span> <span class="text-red-700">Dibatalkan</span>` : rupiah(s.total)}</td>
    </tr>`).join('');
}

async function load() {
  showLoading('dash-min-stock-table-body');
  try {
    const { data } = await apiRequest('/dashboard');
    el('dash-cards').removeAttribute('aria-busy');
    el('dash-cards').innerHTML = data.cards.map(cardHtml).join('');
    el('dash-low-stock').hidden = !data.low_stock;
    if (data.low_stock) renderLowStock(data.low_stock);
    el('dash-my-sales').hidden = !data.my_sales;
    if (data.my_sales) renderMySales(data.my_sales);
    window.lucide?.createIcons();
  } catch (error) {
    el('dash-cards').removeAttribute('aria-busy');
    el('dash-cards').innerHTML = '';
    showFetchError('dash-min-stock-table-body', error);
  }
}

function init() {
  if (el('dash-cards')) load();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
