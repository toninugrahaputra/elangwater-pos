// Halaman Transfer Gudang: daftar, pengiriman (stok asal berkurang), dan konfirmasi terima (stok tujuan bertambah).
import { apiFetchAll, apiRequest } from './api.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';
import { transferStatus } from './status-label.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);
const when = (iso) => new Date(iso).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const badge = (status) => { const [label, tone] = transferStatus(status); return `<span class="px-2 py-0.5 rounded text-[10px] font-bold whitespace-nowrap ${tone}">${esc(label)}</span>`; };
const send = async (path, body) => (await apiRequest(`/stock-transfers${path}`, { method: 'POST', body: JSON.stringify(body) })).data;
const firstError = (error) => Object.values(error.errors || {})[0]?.[0] || error.message;

const state = { page: 1, transfer: null, stocks: [], rows: [] };
const emptyRow = () => ({ product_id: '', qty: '' });

function showView(name) {
  ['list', 'create', 'detail'].forEach((view) => { el(`transfer-${view}`).hidden = view !== name; });
  const start = el('transfer-start');
  if (start) start.hidden = name !== 'list';
}

function showError(id, text) {
  el(id).textContent = text || '';
  el(id).hidden = !text;
}

/* ---------- Daftar ---------- */

async function loadList() {
  const body = el('transfer-table-body');
  try {
    const status = el('transfer-filter').value;
    const json = await apiRequest(`/stock-transfers?page=${state.page}&per_page=${tablePageSize()}${status ? `&status=${status}` : ''}`);
    body.innerHTML = json.data.map((t) => `
      <tr>
        <td class="py-3 px-4 whitespace-nowrap"><span class="font-mono font-bold">${esc(t.transfer_number)}</span><p class="text-fg-subtle">${esc(when(t.sent_at))}</p></td>
        <td class="py-3 px-4 font-semibold">${esc(t.from_warehouse)}</td>
        <td class="py-3 px-4 font-semibold">${esc(t.to_warehouse)}</td>
        <td class="py-3 px-4">${esc(t.items.slice(0, 2).map((i) => `${i.name} (${i.qty})`).join(', '))}${t.items.length > 2 ? `<p class="text-fg-subtle">dan ${t.items.length - 2} barang lain</p>` : ''}</td>
        <td class="py-3 px-4">${esc(t.sent_by ?? '-')}</td>
        <td class="py-3 px-4">${badge(t.status)}${t.has_difference ? '<p class="mt-1 font-semibold text-danger-text whitespace-nowrap">Ada selisih</p>' : ''}</td>
        <td class="py-3 px-4 text-right"><button type="button" data-open="${t.id}" class="text-accent-text hover:underline font-bold text-xs whitespace-nowrap">${t.status === 'sent' && can('transfers.approve') ? 'Terima' : 'Lihat'}</button></td>
      </tr>`).join('') || `<tr><td colspan="7" class="py-10 text-center text-sm text-fg-subtle">${status ? 'Tidak ada transfer dengan status ini.' : 'Belum ada transfer gudang.'}</td></tr>`;
    renderServerPager(el('transfer-pagination'), json.meta, { noun: 'transfer', onPage: (page) => { state.page = page; loadList(); } });
  } catch (error) {
    body.innerHTML = `<tr><td colspan="7" class="py-10 text-center text-sm text-danger-text">Gagal memuat data: ${esc(error.message)}</td></tr>`;
    renderServerPager(el('transfer-pagination'), null);
  }
}

function backToList() {
  state.transfer = null;
  showView('list');
  loadList();
}

/* ---------- Pengiriman ---------- */

const available = () => state.stocks.filter((s) => String(s.warehouse_id) === el('transfer-from').value && s.quantity > 0);
const stockOf = (productId) => available().find((s) => String(s.product_id) === String(productId));

function hintHtml(row) {
  const stock = stockOf(row.product_id);
  if (!stock) return '';
  const over = Number(row.qty) > stock.quantity;
  return `<span class="${over ? 'text-danger-text font-bold' : 'text-fg-subtle'}">${over ? 'Melebihi stok. ' : ''}Tersedia ${stock.quantity} ${esc(stock.product?.unit ?? '')}</span>`;
}

function renderRows() {
  const options = available().sort((a, b) => a.product.name.localeCompare(b.product.name, 'id'));
  const used = new Set(state.rows.map((r) => r.product_id));
  el('transfer-rows').innerHTML = state.rows.map((row, n) => `
    <li data-row="${n}" class="py-4 grid grid-cols-[1fr_auto] sm:grid-cols-[1fr_8rem_auto] gap-3 items-start">
      <div class="field col-span-2 sm:col-span-1 min-w-0">
        <select data-product class="field-input" aria-label="Barang baris ${n + 1}">
          <option value="">Pilih barang</option>
          ${options.filter((s) => String(s.product_id) === row.product_id || !used.has(String(s.product_id))).map((s) => `<option value="${s.product_id}" ${String(s.product_id) === row.product_id ? 'selected' : ''}>${esc(s.product.name)}</option>`).join('')}
        </select>
        <p data-hint class="text-xs" role="status">${hintHtml(row)}</p>
      </div>
      <input data-qty type="number" inputmode="numeric" min="1" step="1" value="${esc(row.qty)}" placeholder="Jumlah" class="field-input text-end tabular-nums" aria-label="Jumlah baris ${n + 1}">
      <button type="button" data-remove class="btn btn-ghost-danger" ${state.rows.length > 1 ? '' : 'disabled'} aria-label="Hapus barang baris ${n + 1}">Hapus</button>
    </li>`).join('');
}

/** Gudang tujuan tidak boleh sama dengan gudang asal. */
function syncWarehouses() {
  const from = el('transfer-from').value;
  const to = el('transfer-to');
  [...to.options].forEach((o) => { o.disabled = o.value === from; });
  if (to.value === from || !to.value) to.value = [...to.options].find((o) => !o.disabled)?.value ?? '';
}

async function openCreate() {
  const button = el('transfer-start');
  button.disabled = true;
  try {
    state.stocks = await apiFetchAll('/product-stocks', 1000);
  } catch (error) {
    toast.error(error.message, 'Gagal Memuat Stok');
    return;
  } finally {
    button.disabled = false;
  }
  el('transfer-create').reset();
  state.rows = [emptyRow()];
  showError('transfer-create-error');
  syncWarehouses();
  renderRows();
  showView('create');
  el('transfer-from').focus();
}

async function submitCreate(event) {
  event.preventDefault();
  const rows = state.rows.filter((r) => r.product_id || r.qty);
  const problem = () => {
    if (!el('transfer-to').value) return 'Gudang tujuan belum ada. Tambahkan gudang kedua di menu Multi Gudang.';
    if (!rows.length) return 'Tambahkan minimal satu barang.';
    if (rows.some((r) => !r.product_id)) return 'Ada baris yang barangnya belum dipilih.';
    const wrong = rows.find((r) => !/^[1-9]\d*$/.test(r.qty));
    if (wrong) return `Isi jumlah ${stockOf(wrong.product_id)?.product.name ?? 'barang'} dengan bilangan bulat, minimal 1.`;
    const over = rows.find((r) => Number(r.qty) > (stockOf(r.product_id)?.quantity ?? 0));
    return over ? `Jumlah ${stockOf(over.product_id)?.product.name ?? 'barang'} melebihi stok yang tersedia.` : '';
  };
  const text = problem();
  showError('transfer-create-error', text);
  if (text) return;

  const button = el('transfer-submit');
  if (button.disabled) return;
  button.disabled = true;
  try {
    const name = (id) => el(id).selectedOptions[0].textContent.trim();
    if (!await Dialog.confirm({
      title: 'Kirim barang?',
      text: `Stok ${rows.length} barang di ${name('transfer-from')} akan langsung berkurang. Stok ${name('transfer-to')} bertambah setelah barang dikonfirmasi datang.`,
      cancelLabel: 'Tidak, kembali',
      confirmLabel: 'Ya, Kirim!',
    })) return;
    const transfer = await send('', {
      from_warehouse_id: Number(el('transfer-from').value),
      to_warehouse_id: Number(el('transfer-to').value),
      notes: el('transfer-notes').value.trim() || null,
      items: rows.map((r) => ({ product_id: Number(r.product_id), qty: Number(r.qty) })),
    });
    toast.success(`${transfer.transfer_number} menunggu konfirmasi terima dari admin toko.`, 'Barang Dikirim');
    state.page = 1;
    backToList();
  } catch (error) {
    showError('transfer-create-error', firstError(error));
  } finally {
    button.disabled = false;
  }
}

/* ---------- Detail dan konfirmasi terima ---------- */

const receiving = () => state.transfer.status === 'sent' && can('transfers.approve');

function renderDetail() {
  const t = state.transfer;
  const editing = receiving();
  el('transfer-title').textContent = t.transfer_number;
  el('transfer-status').innerHTML = badge(t.status);
  el('transfer-route').textContent = `${t.from_warehouse} ke ${t.to_warehouse}`;
  el('transfer-info').textContent = [
    `dikirim ${t.sent_by ?? '-'}, ${when(t.sent_at)}`,
    t.closed_at ? `${t.status === 'received' ? 'diterima' : 'dibatalkan'} ${t.closed_by ?? '-'}, ${when(t.closed_at)}` : '',
  ].filter(Boolean).join(' · ');
  el('transfer-detail-notes').innerHTML = [['Catatan pengirim', t.notes], [t.status === 'cancelled' ? 'Alasan batal' : 'Catatan penerima', t.closing_note]]
    .filter(([, text]) => text).map(([label, text]) => `<p><span class="font-bold">${label}:</span> ${esc(text)}</p>`).join('');
  el('transfer-help').hidden = !editing;
  el('transfer-items').innerHTML = t.items.map((i) => {
    const less = i.received_qty !== null ? i.qty - i.received_qty : 0;
    return `
    <li data-item="${i.id}" class="py-4 flex flex-wrap items-center justify-between gap-3">
      <div class="min-w-0 flex-1"><p class="font-bold text-sm">${esc(i.name)}</p><p class="text-xs text-fg-subtle">Dikirim ${i.qty} ${esc(i.unit)}</p></div>
      ${editing ? `<label class="flex items-center gap-2 text-xs text-fg-subtle">Diterima <input data-received type="number" inputmode="numeric" min="0" max="${i.qty}" step="1" value="${i.qty}" class="field-input w-28 text-end tabular-nums" aria-label="Jumlah diterima ${esc(i.name)}"></label>` : ''}
      ${i.received_qty !== null ? `<p class="text-sm text-right">Diterima <span class="font-bold tabular-nums">${i.received_qty}</span>${less ? `<span class="block text-xs font-bold text-danger-text">Kurang ${less}</span>` : ''}</p>` : ''}
    </li>`;
  }).join('');
  el('transfer-receive-note-field').hidden = !editing;
  el('transfer-receive-note').value = '';
  el('transfer-actions').hidden = !editing;
  showError('transfer-receive-error');
}

async function openDetail(id) {
  try {
    state.transfer = (await apiRequest(`/stock-transfers/${id}`)).data;
    renderDetail();
    showView('detail');
  } catch (error) {
    toast.error(error.message, 'Gagal Membuka Transfer');
  }
}

async function receive() {
  const t = state.transfer;
  const note = el('transfer-receive-note').value.trim();
  const items = [...document.querySelectorAll('#transfer-items [data-item]')].map((li) => ({ id: Number(li.dataset.item), raw: li.querySelector('[data-received]').value.trim() }));
  const wrong = items.find((i) => !/^\d+$/.test(i.raw) || Number(i.raw) > t.items.find((x) => x.id === i.id).qty);
  const less = t.items.reduce((sum, x) => sum + x.qty - Number(items.find((i) => i.id === x.id).raw), 0);
  let text = '';
  if (wrong) { const x = t.items.find((i) => i.id === wrong.id); text = `Isi jumlah diterima ${x.name} antara 0 sampai ${x.qty}.`; }
  else if (less && !note) text = 'Jumlah diterima berbeda dari yang dikirim. Tulis alasannya di catatan.';
  showError('transfer-receive-error', text);
  if (text) return;
  if (!await Dialog.confirm({
    title: 'Konfirmasi barang diterima?',
    text: `Stok ${t.to_warehouse} akan bertambah.${less ? ` Selisih ${less} barang tercatat sebagai tidak sampai dan tidak masuk stok mana pun.` : ''} Ini tidak bisa diubah lagi.`,
    cancelLabel: 'Tidak, kembali',
    confirmLabel: 'Ya, Terima!',
  })) return;
  try {
    state.transfer = await send(`/${t.id}/receive`, { note: note || null, items: items.map((i) => ({ id: i.id, received_qty: Number(i.raw) })) });
    renderDetail();
    toast.success(`Stok ${t.to_warehouse} sudah bertambah.`, 'Barang Diterima');
  } catch (error) {
    showError('transfer-receive-error', firstError(error));
  }
}

async function cancel() {
  const t = state.transfer;
  const result = await Dialog.form({
    title: 'Batalkan transfer?',
    description: `Semua stok kembali ke ${t.from_warehouse}.`,
    submitLabel: 'Batalkan Transfer',
    fields: [{ name: 'note', label: 'Alasan pembatalan', type: 'textarea', required: true, maxlength: 255 }],
    onSubmit: (values) => send(`/${t.id}/cancel`, values),
  });
  if (!result) return;
  state.transfer = result;
  renderDetail();
  toast.success(`Stok kembali ke ${t.from_warehouse}.`, 'Transfer Dibatalkan');
}

function init() {
  if (!document.querySelector('[data-stock-transfers]')) return;
  el('transfer-start')?.addEventListener('click', openCreate);
  el('transfer-filter').addEventListener('change', () => { state.page = 1; loadList(); });
  document.querySelectorAll('[data-transfer-back]').forEach((b) => b.addEventListener('click', backToList));
  el('transfer-table-body').addEventListener('click', (e) => { const b = e.target.closest('[data-open]'); if (b) openDetail(b.dataset.open); });

  el('transfer-from').addEventListener('change', () => {
    syncWarehouses();
    // Barang yang tidak ada stoknya di gudang asal yang baru dikosongkan.
    state.rows.forEach((r) => { if (!stockOf(r.product_id)) r.product_id = ''; });
    renderRows();
  });
  el('transfer-add-row').addEventListener('click', () => {
    state.rows.push(emptyRow());
    renderRows();
    el('transfer-rows').lastElementChild.querySelector('[data-product]').focus();
  });
  el('transfer-rows').addEventListener('change', (e) => {
    if (!e.target.matches('[data-product]')) return;
    const n = Number(e.target.closest('[data-row]').dataset.row);
    state.rows[n].product_id = e.target.value;
    renderRows();
    el('transfer-rows').children[n].querySelector('[data-qty]').focus();
  });
  el('transfer-rows').addEventListener('input', (e) => {
    if (!e.target.matches('[data-qty]')) return;
    const li = e.target.closest('[data-row]');
    const row = state.rows[Number(li.dataset.row)];
    row.qty = e.target.value.trim();
    li.querySelector('[data-hint]').innerHTML = hintHtml(row);
  });
  el('transfer-rows').addEventListener('click', (e) => {
    if (!e.target.closest('[data-remove]') || state.rows.length < 2) return;
    state.rows.splice(Number(e.target.closest('[data-row]').dataset.row), 1);
    renderRows();
  });
  el('transfer-create').addEventListener('submit', submitCreate);

  [['transfer-receive', receive], ['transfer-cancel', cancel]].forEach(([id, action]) => {
    el(id).addEventListener('click', async (e) => {
      const button = e.currentTarget;
      if (button.disabled) return;
      button.disabled = true;
      try { await action(); } finally { button.disabled = false; }
    });
  });
  loadList();
}

document.addEventListener('DOMContentLoaded', init);
