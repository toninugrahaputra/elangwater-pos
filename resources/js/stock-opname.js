// Halaman Stock Opname: daftar, pembuatan, penghitungan (tersimpan otomatis), dan persetujuan.
import { apiRequest } from './api.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';
import { printDocument } from './print.js';

const el = (id) => document.getElementById(id);
const canApprove = () => Array.isArray(window.userPermissions) && window.userPermissions.includes('stock-mutations.approve');
const when = (iso) => new Date(iso).toLocaleString('id-ID', { timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const rupiah = (n) => `${n < 0 ? '-' : ''}Rp ${Math.abs(n).toLocaleString('id-ID')}`;
const signed = (n) => (n > 0 ? `+${n}` : String(n));

const STATUS = {
  counting: ['Dihitung', 'bg-warning-soft text-warning-text'],
  submitted: ['Menunggu Persetujuan', 'bg-info-soft text-info-text'],
  approved: ['Disetujui', 'bg-success-soft text-success-text'],
  cancelled: ['Dibatalkan', 'bg-sunken-hover text-fg-muted'],
};
const REASONS = { rusak: 'Rusak', hilang: 'Hilang', salah_catat: 'Salah catat', lainnya: 'Lainnya' };
const badge = (status) => `<span class="px-2 py-0.5 rounded text-[10px] font-bold whitespace-nowrap ${STATUS[status]?.[1] ?? ''}">${esc(STATUS[status]?.[0] ?? status)}</span>`;

const state = { page: 1, opname: null, filter: 'all', search: '' };
// Penyimpanan per barang diantrekan, supaya isian yang lebih baru tidak tertimpa jawaban yang lebih lama.
const saving = new Map();

const send = async (path, method = 'POST', body = {}) => (await apiRequest(`/stock-opnames${path}`, { method, body: JSON.stringify(body) })).data;
const firstError = (error) => Object.values(error.errors || {})[0]?.[0] || error.message;

/* ---------- Daftar ---------- */

async function loadList() {
  const body = el('opname-table-body');
  try {
    const json = await apiRequest(`/stock-opnames?page=${state.page}&per_page=${tablePageSize()}`);
    body.innerHTML = json.data.map((o) => `
      <tr>
        <td class="py-3 px-4 font-mono font-bold whitespace-nowrap">${esc(o.opname_number)}</td>
        <td class="py-3 px-4 whitespace-nowrap">${esc(when(o.created_at))}<p class="text-fg-subtle">${esc(o.created_by ?? '-')}</p></td>
        <td class="py-3 px-4"><span class="font-bold">${esc(o.warehouse)}</span><p class="text-fg-subtle">${esc(o.scope)}</p></td>
        <td class="py-3 px-4 whitespace-nowrap">${o.counted_items} / ${o.total_items}<p class="text-fg-subtle">${o.different_items} selisih</p></td>
        <td class="py-3 px-4">${badge(o.status)}</td>
        <td class="py-3 px-4 text-right"><button type="button" data-open="${o.id}" class="text-accent-text hover:underline font-bold text-xs">${o.status === 'counting' ? 'Lanjutkan' : 'Buka'}</button></td>
      </tr>`).join('') || '<tr><td colspan="6" class="py-10 text-center text-sm text-fg-subtle">Belum ada stock opname.</td></tr>';
    renderServerPager(el('opname-pagination'), json.meta, { noun: 'opname', onPage: (page) => { state.page = page; loadList(); } });
  } catch (error) {
    body.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-sm text-danger-text">Gagal memuat data: ${esc(error.message)}</td></tr>`;
    renderServerPager(el('opname-pagination'), null);
  }
}

function showView(name) {
  ['list', 'create', 'detail'].forEach((view) => { el(`opname-${view}`).hidden = view !== name; });
  el('opname-start').hidden = name !== 'list';
}

function backToList() {
  state.opname = null;
  window.history.replaceState(null, '', window.location.pathname);
  showView('list');
  loadList();
}

/* ---------- Pembuatan ---------- */

function syncScope() {
  const scope = el('opname-scope').value;
  el('opname-category-field').hidden = scope !== 'category';
  el('opname-products-field').hidden = scope !== 'products';
}

async function create(event) {
  event.preventDefault();
  const button = event.submitter ?? event.target.querySelector('[type="submit"]');
  const error = el('opname-create-error');
  const scope = el('opname-scope').value;
  const ids = [...document.querySelectorAll('#opname-products input:checked')].map((i) => Number(i.value));
  error.hidden = true;
  if (scope === 'products' && !ids.length) {
    error.textContent = 'Pilih minimal satu barang.';
    error.hidden = false;
    return;
  }
  button.disabled = true;
  try {
    const opname = await send('', 'POST', {
      warehouse_id: Number(el('opname-warehouse').value),
      category_id: scope === 'category' ? Number(el('opname-category').value) : null,
      product_ids: scope === 'products' ? ids : null,
    });
    openOpname(opname);
  } catch (e) {
    error.textContent = firstError(e);
    error.hidden = false;
  } finally {
    button.disabled = false;
  }
}

/* ---------- Penghitungan ---------- */

function openOpname(opname) {
  state.opname = opname;
  state.filter = 'all';
  state.search = el('opname-search').value = '';
  window.history.replaceState(null, '', `?id=${opname.id}`);
  showView('detail');
  renderDetail();
}

const resultText = (i) => {
  if (i.difference === null) return '<span class="text-fg-subtle">Belum dihitung</span>';
  const value = i.difference_value ? ` <span class="text-fg-subtle font-medium">(${esc(rupiah(i.difference_value))})</span>` : '';
  if (i.difference === 0) return `<span class="text-success-text font-bold">Cocok</span> <span class="text-fg-subtle">sistem ${i.system_qty}</span>`;
  return `<span class="text-danger-text font-bold">Selisih ${signed(i.difference)}</span>${value} <span class="text-fg-subtle">sistem ${i.system_qty}</span>`;
};

function rowHtml(i) {
  const editing = state.opname.status === 'counting';
  const explain = i.difference
    ? (editing ? `
        <div class="flex flex-col sm:flex-row gap-2 sm:col-span-2">
          <select data-reason class="field-input sm:w-44" aria-label="Alasan selisih ${esc(i.name)}">
            <option value="">Pilih alasan</option>
            ${Object.entries(REASONS).map(([value, label]) => `<option value="${value}" ${i.reason === value ? 'selected' : ''}>${label}</option>`).join('')}
          </select>
          <input data-note class="field-input flex-1" maxlength="255" value="${esc(i.note ?? '')}" placeholder="${i.reason === 'lainnya' ? 'Keterangan wajib diisi' : 'Keterangan (opsional)'}" aria-label="Keterangan ${esc(i.name)}">
        </div>` : `<p class="text-xs text-fg-muted sm:col-span-2">${esc(REASONS[i.reason] ?? '-')}${i.note ? `, ${esc(i.note)}` : ''}</p>`)
    : '';
  return `
    <div class="min-w-0">
      <p class="font-bold text-sm">${esc(i.name)}</p>
      <p class="text-xs text-fg-subtle font-mono">${esc(i.sku)}</p>
      <p class="text-xs mt-1" data-result role="status">${resultText(i)}</p>
    </div>
    <div class="flex items-center gap-2 sm:justify-end">
      ${editing
    ? `<input data-qty type="number" inputmode="numeric" min="0" step="1" value="${i.physical_qty ?? ''}" placeholder="Fisik" class="field-input w-28 text-end tabular-nums" aria-label="Jumlah fisik ${esc(i.name)}">`
    : `<span class="font-bold text-sm tabular-nums">${i.physical_qty ?? '-'}</span>`}
      <span class="text-xs text-fg-subtle w-12">${esc(i.unit)}</span>
      ${editing && i.physical_qty !== null ? '<button type="button" data-clear class="text-xs font-bold text-accent-text hover:underline">Hitung ulang</button>' : ''}
    </div>
    ${explain}`;
}

const visible = (i) => (
  (state.filter === 'all' || (state.filter === 'todo' ? i.physical_qty === null : Boolean(i.difference)))
  && `${i.name} ${i.sku}`.toLowerCase().includes(state.search)
);

function renderSummary() {
  const { items } = state.opname;
  const counted = items.filter((i) => i.physical_qty !== null);
  const different = items.filter((i) => i.difference);
  const numbers = { all: items.length, todo: items.length - counted.length, diff: different.length };
  el('opname-filters').querySelectorAll('button').forEach((b) => {
    b.setAttribute('aria-pressed', String(b.dataset.filter === state.filter));
    b.querySelector('span').textContent = numbers[b.dataset.filter];
  });
  const value = different.reduce((sum, i) => sum + (i.difference_value ?? 0), 0);
  el('opname-progress').textContent = `${counted.length} dari ${items.length} barang dihitung, ${different.length} selisih${canApprove() ? `, nilai selisih ${rupiah(value)}` : ''}.`;
}

function renderRows() {
  const rows = state.opname.items.filter(visible);
  el('opname-items').innerHTML = rows.map((i) => `<li data-item="${i.id}" class="py-4 grid grid-cols-1 sm:grid-cols-[1fr_auto] gap-3 items-center">${rowHtml(i)}</li>`).join('')
    || '<li class="py-10 text-center text-sm text-fg-subtle">Tidak ada barang pada pilihan ini.</li>';
}

function renderDetail() {
  const o = state.opname;
  el('opname-title').textContent = o.opname_number;
  el('opname-status').innerHTML = badge(o.status);
  el('opname-info').textContent = [
    `${o.warehouse}, ${o.scope}`,
    `dibuat ${o.created_by ?? '-'}, ${when(o.created_at)}`,
    o.submitted_at && o.status !== 'counting' ? `diajukan ${o.submitted_by ?? '-'}, ${when(o.submitted_at)}` : '',
    o.closed_at ? `${o.status === 'approved' ? 'disetujui' : 'dibatalkan'} ${o.closed_by ?? '-'}, ${when(o.closed_at)}` : '',
  ].filter(Boolean).join(' · ');
  el('opname-review-note').hidden = !(o.status === 'counting' && o.review_note);
  el('opname-review-note').textContent = o.review_note ? `Dikembalikan: ${o.review_note}` : '';
  el('opname-help').hidden = o.status !== 'counting';
  const show = {
    print: o.status === 'counting', submit: o.status === 'counting',
    cancel: ['counting', 'submitted'].includes(o.status),
    back: o.status === 'submitted' && canApprove(), approve: o.status === 'submitted' && canApprove(),
  };
  Object.entries(show).forEach(([action, on]) => { document.querySelector(`[data-opname-action="${action}"]`).hidden = !on; });
  renderSummary();
  renderRows();
}

/** Simpan satu barang. Hanya barisnya yang digambar ulang, supaya isian lain tidak hilang. */
function saveItem(id, path, body, focus) {
  const opnameId = state.opname.id;
  const job = (saving.get(id) ?? Promise.resolve()).then(async () => {
    const item = await send(`/${opnameId}/items/${id}/${path}`, 'PUT', body);
    if (state.opname?.id !== opnameId) return;
    const index = state.opname.items.findIndex((i) => i.id === id);
    state.opname.items[index] = item;
    renderSummary();
    const row = document.querySelector(`[data-item="${id}"]`);
    if (!row) return;
    const active = row.contains(document.activeElement) ? ['data-qty', 'data-reason', 'data-note'].find((a) => document.activeElement.hasAttribute(a)) : null;
    // Jangan menggambar ulang baris yang sedang diketik di kolom keterangan.
    if (active === 'data-note' && path === 'reason') return;
    row.innerHTML = rowHtml(item);
    (row.querySelector(`[${focus ?? active}]`))?.focus();
  }).catch((error) => {
    toast.error(firstError(error), 'Belum Tersimpan');
    const row = document.querySelector(`[data-item="${id}"] [data-result]`);
    if (row) row.innerHTML = '<span class="text-danger-text font-bold">Belum tersimpan. Isi ulang jumlahnya.</span>';
    throw error;
  });
  saving.set(id, job);
  job.catch(() => {}).finally(() => { if (saving.get(id) === job) saving.delete(id); });
  return job;
}

function onItemChange(event) {
  const row = event.target.closest('[data-item]');
  if (!row) return;
  const id = Number(row.dataset.item);
  if (event.target.matches('[data-qty]')) {
    const raw = event.target.value.trim();
    if (!event.target.checkValidity() || (raw !== '' && !/^\d+$/.test(raw))) {
      toast.error('Isi dengan bilangan bulat, minimal 0.', 'Jumlah Tidak Valid');
      return;
    }
    saveItem(id, 'count', { physical_qty: raw === '' ? null : Number(raw) }).catch(() => {});
  } else if (event.target.matches('[data-reason], [data-note]')) {
    saveItem(id, 'reason', {
      reason: row.querySelector('[data-reason]').value || null,
      note: row.querySelector('[data-note]').value.trim() || null,
    }).catch(() => {});
  }
}

async function runAction(action) {
  const o = state.opname;
  if (action === 'print') { printSheet(o); return; }
  document.activeElement?.blur(); // isian terakhir ikut tersimpan
  const results = await Promise.allSettled([...saving.values()]);
  if (results.some((r) => r.status === 'rejected')) return;

  const different = o.items.filter((i) => i.difference);
  const skipped = o.items.filter((i) => i.physical_qty === null).length;
  const ask = {
    submit: { title: 'Ajukan opname?', text: `${different.length} barang selisih akan diperiksa sebelum stok dikoreksi.${skipped ? ` ${skipped} barang belum dihitung dan akan dilewati.` : ''}`, cancelLabel: 'Tidak, kembali', confirmLabel: 'Ya, Ajukan!' },
    approve: { title: 'Setujui opname?', text: `Stok ${different.length} barang di ${o.warehouse} akan dikoreksi. Ini tidak bisa diubah lagi.`, cancelLabel: 'Tidak, kembali', confirmLabel: 'Ya, Koreksi Stok!' },
    cancel: { title: 'Batalkan opname?', text: 'Hasil hitungan tidak dipakai dan stok tidak berubah.', cancelLabel: 'Tidak, lanjutkan', confirmLabel: 'Ya, Batalkan!', tone: 'danger' },
  }[action];

  if (action === 'back') {
    const result = await Dialog.form({
      title: 'Kembalikan untuk dihitung ulang',
      submitLabel: 'Kembalikan',
      fields: [{ name: 'note', label: 'Yang perlu dihitung ulang', type: 'textarea', required: true, maxlength: 255 }],
      onSubmit: (values) => send(`/${o.id}/send-back`, 'POST', values),
    });
    if (result) { state.opname = result; renderDetail(); toast.success(`${result.opname_number} dikembalikan.`); }
    return;
  }
  if (!await Dialog.confirm(ask)) return;
  try {
    state.opname = await send(`/${o.id}/${action}`);
    renderDetail();
    toast.success({ submit: 'Menunggu persetujuan admin toko.', approve: 'Stok sudah dikoreksi dan tercatat di Kartu Stok.', cancel: 'Stok tidak berubah.' }[action], `${o.opname_number} ${STATUS[state.opname.status][0]}`);
  } catch (error) {
    toast.error(firstError(error), 'Belum Berhasil');
  }
}

/** Lembar hitung tanpa stok sistem. */
function printSheet(o) {
  printDocument({
    title: `Lembar Hitung ${o.opname_number}`,
    css: `@page { margin: 12mm; } * { box-sizing: border-box; margin: 0; } body { font: 11px/1.4 Arial, sans-serif; color: #000; }
      h1 { font-size: 16px; } p { margin: 1mm 0 4mm; } table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #000; padding: 1.5mm 2mm; text-align: left; } tr { break-inside: avoid; } .q { width: 28mm; } .k { width: 45mm; }`,
    html: `<h1>Lembar Hitung ${esc(o.opname_number)}</h1><p>${esc(o.warehouse)}, ${esc(o.scope)}. Petugas: ........................ Tanggal: ........................</p>
      <table><thead><tr><th>No</th><th>Barang</th><th>Satuan</th><th class="q">Jumlah fisik</th><th class="k">Keterangan</th></tr></thead>
      <tbody>${o.items.map((i, n) => `<tr><td>${n + 1}</td><td>${esc(i.name)}</td><td>${esc(i.unit)}</td><td></td><td></td></tr>`).join('')}</tbody></table>`,
  });
}

async function openById(id) {
  try {
    openOpname((await apiRequest(`/stock-opnames/${id}`)).data);
  } catch (error) {
    toast.error(error.message, 'Gagal Membuka Opname');
    backToList();
  }
}

function init() {
  if (!document.querySelector('[data-stock-opname]')) return;
  el('opname-start').addEventListener('click', () => { el('opname-create-error').hidden = true; showView('create'); el('opname-warehouse').focus(); });
  document.querySelectorAll('[data-opname-back]').forEach((b) => b.addEventListener('click', backToList));
  el('opname-table-body').addEventListener('click', (e) => { const b = e.target.closest('[data-open]'); if (b) openById(b.dataset.open); });
  el('opname-scope').addEventListener('change', syncScope);
  el('opname-product-search').addEventListener('input', (e) => {
    const text = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#opname-products label').forEach((l) => { l.hidden = !l.textContent.toLowerCase().includes(text); });
  });
  el('opname-product-search').addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
  el('opname-create').addEventListener('submit', create);
  el('opname-filters').addEventListener('click', (e) => {
    const b = e.target.closest('[data-filter]');
    if (b) { state.filter = b.dataset.filter; renderSummary(); renderRows(); }
  });
  el('opname-search').addEventListener('input', (e) => { state.search = e.target.value.trim().toLowerCase(); renderRows(); });
  el('opname-items').addEventListener('change', onItemChange);
  el('opname-items').addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' || !e.target.matches('[data-qty]')) return;
    e.preventDefault(); // Enter pindah ke barang berikutnya
    const inputs = [...document.querySelectorAll('#opname-items [data-qty]')];
    const next = inputs[inputs.indexOf(e.target) + 1];
    if (next) next.focus(); else e.target.blur();
  });
  el('opname-items').addEventListener('click', (e) => {
    if (e.target.closest('[data-clear]')) saveItem(Number(e.target.closest('[data-item]').dataset.item), 'count', { physical_qty: null }, 'data-qty').catch(() => {});
  });
  document.querySelectorAll('[data-opname-action]').forEach((b) => b.addEventListener('click', async () => {
    if (b.disabled) return;
    b.disabled = true;
    try { await runAction(b.dataset.opnameAction); } finally { b.disabled = false; }
  }));

  const id = new URLSearchParams(window.location.search).get('id');
  if (/^\d+$/.test(id ?? '')) openById(id); else loadList();
}

document.addEventListener('DOMContentLoaded', init);
