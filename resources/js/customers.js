// Pelanggan: halaman daftar, pilihan pelanggan di kasir, dan laporan pelanggan.
import { actionMenu } from './action-menu.js';
import { apiRequest } from './api.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);
const rupiah = (value) => `Rp ${Number(value ?? 0).toLocaleString('id-ID')}`;
const dateLabel = (date) => new Date(`${String(date).slice(0, 10)}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
const debounce = (fn, ms = 250) => {
  let timer;
  return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), ms); };
};

/* ---------- Pilihan pelanggan di kasir ---------- */

let selected = null;
let filledFrom = null; // pelanggan yang terakhir mengisi alamat kirim

export const selectedCustomer = () => selected;

export function selectCustomer(customer) {
  selected = customer ?? null;
  const input = el('pos-customer-search');
  if (!input) return;
  input.value = selected?.name ?? '';
  el('pos-customer-clear').hidden = !selected;
  const info = el('pos-customer-info');
  info.hidden = !selected;
  info.textContent = selected ? [selected.phone, selected.address].filter(Boolean).join(', ') || 'Belum ada no. HP dan alamat' : '';
  closeList();
}

/** Isian yang sudah diketik kasir untuk pelanggan yang sama tidak ditimpa. */
export function fillDelivery() {
  if ((selected?.id ?? null) === filledFrom) return;
  filledFrom = selected?.id ?? null;
  el('delivery-name').value = selected?.name ?? '';
  el('delivery-phone').value = selected?.phone ?? '';
  el('delivery-address').value = selected?.address ?? '';
}
export const forgetDelivery = () => { filledFrom = null; };

let options = [];
let active = -1;
let pickerRequest = 0;

function closeList() {
  pickerRequest += 1; // hasil yang masih di jalan tidak boleh membuka daftar lagi
  el('pos-customer-list').hidden = true;
  el('pos-customer-search').setAttribute('aria-expanded', 'false');
  el('pos-customer-search').removeAttribute('aria-activedescendant');
  active = -1;
}

function highlight(index) {
  active = index;
  el('pos-customer-list').querySelectorAll('[role="option"]').forEach((item, i) => {
    item.setAttribute('aria-selected', String(i === index));
    item.classList.toggle('bg-canvas', i === index);
    if (i === index) item.scrollIntoView?.({ block: 'nearest' });
  });
  el('pos-customer-search').setAttribute('aria-activedescendant', `pos-customer-option-${index}`);
}

async function searchCustomers() {
  const request = ++pickerRequest;
  const list = el('pos-customer-list');
  const params = new URLSearchParams({ active: 1, per_page: 8 });
  const search = el('pos-customer-search').value.trim();
  if (search) params.set('search', search);
  try {
    const { data } = await apiRequest(`/customers?${params}`);
    if (request !== pickerRequest) return;
    options = data;
    list.innerHTML = data.map((c, i) => `
      <li id="pos-customer-option-${i}" role="option" aria-selected="false" data-index="${i}" class="px-4 py-2.5 cursor-pointer hover:bg-canvas">
        <p class="text-sm font-bold">${esc(c.name)}</p>
        <p class="text-xs text-fg-subtle truncate">${esc([c.phone, c.address].filter(Boolean).join(', ') || '-')}</p>
      </li>`).join('') || `<li class="px-4 py-3 text-xs text-fg-subtle">${search ? 'Pelanggan tidak ditemukan.' : 'Belum ada pelanggan terdaftar.'}</li>`;
  } catch (error) {
    if (request !== pickerRequest) return;
    options = [];
    list.innerHTML = `<li class="px-4 py-3 text-xs text-danger-text">Gagal mencari: ${esc(error.message)}</li>`;
  }
  active = -1;
  list.hidden = false;
  el('pos-customer-search').setAttribute('aria-expanded', 'true');
}

function initPicker() {
  const input = el('pos-customer-search');
  if (!input) return;
  const search = debounce(() => { if (document.activeElement === input) searchCustomers(); });
  input.addEventListener('focus', () => { input.select(); searchCustomers(); });
  input.addEventListener('input', () => {
    const text = input.value;
    if (selected) { selectCustomer(null); input.value = text; }
    search();
  });
  // Teks yang tidak dipilih dari daftar dihapus supaya tidak terlihat seperti sudah terpilih.
  input.addEventListener('blur', () => selectCustomer(selected));
  input.addEventListener('keydown', (e) => {
    const open = !el('pos-customer-list').hidden;
    if (e.key === 'Escape' && open) { e.preventDefault(); closeList(); }
    if (!open || !options.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      const step = e.key === 'ArrowDown' ? 1 : -1;
      highlight(active < 0 && step < 0 ? options.length - 1 : (active + step + options.length) % options.length);
    }
    if (e.key === 'Enter') { e.preventDefault(); selectCustomer(options[Math.max(active, 0)]); }
  });
  const list = el('pos-customer-list');
  list.addEventListener('mousedown', (e) => e.preventDefault()); // fokus tetap di isian
  list.addEventListener('click', (e) => {
    const item = e.target.closest('[data-index]');
    if (item) selectCustomer(options[Number(item.dataset.index)]);
  });
  el('pos-customer-clear').addEventListener('click', () => selectCustomer(null));
}
// Dipakai Hold Bill di halaman kasir.
window.posCustomer = { get: selectedCustomer, set: selectCustomer };

/* ---------- Laporan (dipanggil halaman Laporan) ---------- */

const EMPTY = {
  top: 'Belum ada penjualan dengan pelanggan terdaftar.',
  active: 'Belum ada pelanggan yang membeli dalam 30 hari terakhir.',
  inactive: 'Semua pelanggan membeli dalam 30 hari terakhir.',
};
const REPORTS = { 'top-customer': 'top', 'customer-aktif': 'active', 'customer-tidak-aktif': 'inactive' };
let reportRequest = 0;

window.customerReport = {
  async load(report) {
    const type = REPORTS[report];
    const box = el('table-rep-cust-container');
    const request = ++reportRequest;
    const notice = (text) => `<div class="py-10 text-center text-sm text-fg-subtle">${esc(text)}</div>`;
    box.innerHTML = notice('Memuat data...');
    try {
      const rows = (await apiRequest(`/customers/report?type=${type}`)).data;
      if (request !== reportRequest) return;
      box.innerHTML = !rows.length ? notice(EMPTY[type]) : `
        <table class="w-full min-w-[560px] text-left border-collapse text-xs">
          <thead><tr class="border-b border-line font-bold text-fg-subtle bg-canvas/40">
            <th class="py-2.5 px-3">Pelanggan</th><th class="py-2.5 px-3">No. HP</th><th class="py-2.5 px-3">Terakhir beli</th>
            <th class="py-2.5 px-3 text-right">Transaksi</th><th class="py-2.5 px-3 text-right">Total belanja</th>
          </tr></thead>
          <tbody>${rows.map((r) => `<tr class="border-b border-canvas/50">
            <td class="py-2.5 px-3 font-bold">${esc(r.name)}</td><td class="py-2.5 px-3 font-mono">${esc(r.phone ?? '-')}</td>
            <td class="py-2.5 px-3 whitespace-nowrap">${r.last_date ? esc(dateLabel(r.last_date)) : 'Belum pernah'}</td>
            <td class="py-2.5 px-3 text-right tabular-nums">${esc(r.count)}</td><td class="py-2.5 px-3 text-right tabular-nums font-bold whitespace-nowrap">${rupiah(r.total)}</td>
          </tr>`).join('')}</tbody>
        </table>
        <p class="text-xs text-fg-subtle mt-3">Total belanja sejak awal. ${type === 'top' ? 'Paling banyak 20 pelanggan.' : 'Batas aktif 30 hari terakhir, paling banyak 100 pelanggan.'}</p>`;
    } catch (error) {
      if (request === reportRequest) box.innerHTML = notice(`Gagal memuat laporan: ${error.message}`);
    }
  },
};

/* ---------- Halaman Pelanggan ---------- */

const page = { number: 1, search: '', rows: [], request: 0 };

const rowHtml = (c) => `
  <tr>
    <td class="py-3 px-4"><span class="font-bold">${esc(c.name)}</span>${c.is_active ? '' : ' <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sunken-hover text-fg-muted">Nonaktif</span>'}</td>
    <td class="py-3 px-4 font-mono whitespace-nowrap">${esc(c.phone ?? '-')}</td>
    <td class="py-3 px-4 text-fg-muted">${esc(c.address ?? '-')}</td>
    <td class="py-3 px-4 text-fg-muted">${esc(c.notes ?? '-')}</td>
    <td class="py-3 px-4 text-right whitespace-nowrap">
      ${can('sales.index') ? `<button type="button" data-history="${c.id}" class="text-accent-text hover:underline font-bold text-xs">Riwayat</button>` : ''}
      ${actionMenu(`customer-menu-${c.id}`, c.name, [
    can('customers.edit') && { text: 'Ubah', attr: `data-edit="${c.id}"` },
    can('customers.delete') && { text: 'Hapus', attr: `data-delete="${c.id}"`, danger: true },
  ])}
    </td>
  </tr>`;

async function load() {
  const request = ++page.request;
  const params = new URLSearchParams({ page: page.number, per_page: tablePageSize() });
  if (page.search) params.set('search', page.search);
  const body = el('customers-body');
  const message = (text) => { body.innerHTML = `<tr><td colspan="5" class="py-10 text-center text-sm text-fg-subtle">${esc(text)}</td></tr>`; };
  try {
    const json = await apiRequest(`/customers?${params}`);
    if (request !== page.request) return;
    page.rows = json.data;
    if (page.rows.length) body.innerHTML = page.rows.map(rowHtml).join('');
    else if (page.number > 1) { page.number -= 1; load(); return; }
    else message(page.search ? 'Tidak ada pelanggan yang cocok.' : 'Belum ada pelanggan.');
    renderServerPager(el('customers-pagination'), json.meta, { noun: 'pelanggan', onPage: (n) => { page.number = n; load(); } });
  } catch (error) {
    if (request !== page.request) return;
    message(`Gagal memuat data: ${error.message}`);
    renderServerPager(el('customers-pagination'), null);
  }
}

async function edit(customer = null) {
  const saved = await Dialog.form({
    title: customer ? 'Ubah Pelanggan' : 'Tambah Pelanggan',
    submitLabel: 'Simpan',
    fields: [
      { name: 'name', label: 'Nama pelanggan atau toko', required: true, maxlength: 100 },
      { name: 'phone', label: 'No. HP', type: 'tel', maxlength: 30, placeholder: '08...' },
      { name: 'address', label: 'Alamat lengkap', type: 'textarea', maxlength: 500, placeholder: 'Dipakai untuk pengiriman' },
      { name: 'notes', label: 'Catatan', maxlength: 255, placeholder: 'Opsional, misalnya patokan rumah' },
      ...(customer ? [{ name: 'is_active', label: 'Status', type: 'select', required: true, options: [{ value: '1', label: 'Aktif' }, { value: '0', label: 'Nonaktif, tidak muncul di kasir' }] }] : []),
    ],
    values: customer ? { ...customer, is_active: customer.is_active ? '1' : '0' } : {},
    onSubmit: async (values) => (await apiRequest(customer ? `/customers/${customer.id}` : '/customers', { method: customer ? 'PUT' : 'POST', body: JSON.stringify(values) })).data,
  });
  if (!saved) return;
  toast.success(`${saved.name} tersimpan.`);
  load();
}

async function remove(customer) {
  const ok = await Dialog.confirm({ title: 'Hapus pelanggan?', text: `${customer.name} akan dihapus dan tidak bisa dikembalikan.`, cancelLabel: 'Tidak, simpan', confirmLabel: 'Ya, Hapus!', tone: 'danger' });
  if (!ok) return;
  try {
    await apiRequest(`/customers/${customer.id}`, { method: 'DELETE' });
    toast.success(`${customer.name} dihapus.`);
    load();
  } catch (error) {
    toast.error(error.message, 'Tidak Bisa Dihapus');
  }
}

async function history(customer) {
  try {
    const { data } = await apiRequest(`/customers/${customer.id}/sales`);
    Dialog.show({
      title: `Riwayat ${customer.name}`,
      html: `
        <p class="text-sm mb-3"><strong>${esc(data.count)} transaksi</strong>, total ${rupiah(data.total)}</p>
        ${data.sales.map((s) => `
          <div class="py-3 border-t border-line text-xs">
            <div class="flex justify-between gap-3"><span class="font-mono font-bold">${esc(s.invoice_number)}</span><span class="font-bold whitespace-nowrap ${s.status === 'cancelled' ? 'line-through text-fg-subtle' : ''}">${rupiah(s.total)}</span></div>
            <p class="text-fg-subtle">${esc(dateLabel(s.date))}${s.status === 'cancelled' ? ', dibatalkan' : ''}</p>
            <p class="text-fg-muted">${esc(s.items)}</p>
          </div>`).join('') || '<p class="text-sm text-fg-subtle">Belum pernah belanja.</p>'}
        ${data.sales.length === 20 ? '<p class="text-xs text-fg-subtle pt-3 border-t border-line">Menampilkan 20 transaksi terakhir.</p>' : ''}`,
    });
  } catch (error) {
    toast.error(error.message, 'Gagal Memuat Riwayat');
  }
}

function initPage() {
  if (!el('customers-body')) return;
  el('customers-add').addEventListener('click', () => edit());
  el('customers-search').addEventListener('input', debounce((e) => { page.search = e.target.value.trim(); page.number = 1; load(); }));
  el('customers-body').addEventListener('click', (e) => {
    const button = e.target.closest('button[data-history], button[data-edit], button[data-delete]');
    if (!button) return;
    const { history: h, edit: u, delete: d } = button.dataset;
    const customer = page.rows.find((c) => String(c.id) === (h ?? u ?? d));
    if (h) history(customer);
    else if (u) edit(customer);
    else remove(customer);
  });
  load();
}

document.addEventListener('DOMContentLoaded', () => { initPicker(); initPage(); });
