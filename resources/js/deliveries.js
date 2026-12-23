// Halaman Delivery Order: daftar, perubahan status, bukti kirim, dan cetak surat jalan.
import { apiRequest } from './api.js';
import { Dialog, esc, toast } from './dialog.js';
import { renderServerPager, tablePageSize } from './pagination.js';
import { shrinkImage } from './product-image.js';
import { printDocument } from './print.js';

const el = (id) => document.getElementById(id);
const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);

const TIME_ZONE = 'Asia/Jakarta';
export const today = () => new Date().toLocaleDateString('en-CA', { timeZone: TIME_ZONE }); // YYYY-MM-DD
const dateTime = (iso) => new Date(iso).toLocaleString('id-ID', { timeZone: TIME_ZONE, day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const dateOnly = (date) => new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

const STATUS = {
  waiting: ['Menunggu', 'bg-warning-soft text-warning-text'],
  shipping: ['Dikirim', 'bg-info-soft text-info-text'],
  delivered: ['Terkirim', 'bg-success-soft text-success-text'],
  failed: ['Gagal', 'bg-danger-soft text-danger-text'],
  cancelled: ['Dibatalkan', 'bg-sunken-hover text-fg-muted'],
};
export const deliveryLabel = (status) => STATUS[status]?.[0] ?? status;
const badge = (status) => `<span class="px-2 py-0.5 rounded text-[10px] font-bold whitespace-nowrap ${STATUS[status]?.[1] ?? ''}">${esc(deliveryLabel(status))}</span>`;
const isLate = (d) => ['waiting', 'failed'].includes(d.status) && d.scheduled_date < today();

/** Isian alamat, dipakai saat membuat DO dari penjualan dan saat mengubah DO. */
const addressFields = (minDate) => [
  { name: 'recipient_name', label: 'Nama penerima', required: true, maxlength: 100 },
  { name: 'phone', label: 'No. HP', type: 'tel', required: true, maxlength: 30, placeholder: '08...' },
  { name: 'address', label: 'Alamat lengkap', type: 'textarea', required: true, maxlength: 500 },
  { name: 'scheduled_date', label: 'Jadwal kirim', type: 'date', required: true, min: minDate },
  { name: 'notes', label: 'Catatan untuk driver', maxlength: 255, placeholder: 'Opsional, misalnya patokan rumah' },
];

export async function createDeliveryFor(sale) {
  const delivery = await Dialog.form({
    title: 'Buat Delivery Order',
    description: `Untuk penjualan ${sale.invoice_number}. Stok tidak dipotong lagi.`,
    submitLabel: 'Buat DO',
    fields: addressFields(today()),
    values: { scheduled_date: today(), recipient_name: sale.customer?.name, phone: sale.customer?.phone, address: sale.customer?.address },
    onSubmit: async (values) => (await apiRequest(`/sales/${sale.id}/delivery`, { method: 'POST', body: JSON.stringify(values) })).data,
  });
  if (delivery) toast.success(`${delivery.delivery_number} dibuat. Lanjutkan di menu Delivery Order.`, 'DO Dibuat');
  return delivery;
}

const state = { page: 1, search: '', status: '', rows: [], request: 0 };

const message = (text) => {
  el('delivery-table-body').innerHTML = `<tr><td colspan="6" class="py-10 text-center text-sm text-fg-subtle">${esc(text)}</td></tr>`;
};

const NEXT = { waiting: ['ship', 'Berangkatkan'], shipping: ['deliver', 'Selesaikan'], failed: ['reschedule', 'Jadwalkan Ulang'] };

function renderRows() {
  el('delivery-table-body').innerHTML = state.rows.map((d) => {
    const next = can('sales.create') ? NEXT[d.status] : null;
    return `
      <tr>
        <td class="py-3 px-4 font-mono font-bold whitespace-nowrap">${esc(d.delivery_number)}<br><span class="font-medium text-fg-subtle">${esc(d.invoice_number)}</span></td>
        <td class="py-3 px-4"><span class="font-bold">${esc(d.recipient_name)}</span> <span class="text-fg-subtle whitespace-nowrap">${esc(d.phone)}</span><p class="text-fg-muted mt-0.5">${esc(d.address)}</p></td>
        <td class="py-3 px-4 text-fg-muted">${d.items.map((i) => `${esc(i.name)} (${esc(i.qty)})`).join(', ')}</td>
        <td class="py-3 px-4 whitespace-nowrap">${esc(dateOnly(d.scheduled_date))}${isLate(d) ? '<p class="text-danger-text font-bold">Terlambat</p>' : ''}<p class="text-fg-subtle">${esc(d.driver_name ?? 'Belum ada driver')}</p></td>
        <td class="py-3 px-4">${badge(d.status)}</td>
        <td class="py-3 px-4 text-right whitespace-nowrap">
          <button type="button" data-action="detail" data-id="${d.id}" class="text-accent-text hover:underline font-bold text-xs">Detail</button>
          ${next ? `<button type="button" data-action="${next[0]}" data-id="${d.id}" class="bg-accent hover:bg-accent-hover text-fg font-bold text-xs px-3 py-1.5 rounded-lg ml-2">${next[1]}</button>` : ''}
        </td>
      </tr>`;
  }).join('');
}

function renderTabs(counts) {
  const all = Object.values(counts).reduce((a, b) => a + b, 0);
  el('delivery-tabs').querySelectorAll('button').forEach((button) => {
    const status = button.dataset.status;
    button.setAttribute('aria-pressed', String(status === state.status));
    button.querySelector('span').textContent = status ? counts[status] : all;
  });
}

async function load() {
  const request = ++state.request;
  const params = new URLSearchParams({ page: state.page, per_page: tablePageSize() });
  if (state.search) params.set('search', state.search);
  if (state.status) params.set('status', state.status);
  try {
    const json = await apiRequest(`/deliveries?${params}`);
    if (request !== state.request) return; // filter sudah diganti lagi
    if (!json.data.length && state.page > 1) { state.page = 1; load(); return; }
    state.rows = json.data;
    renderTabs(json.counts);
    if (state.rows.length) renderRows();
    else message(state.search || state.status ? 'Tidak ada DO yang cocok.' : 'Belum ada DO. Centang "Kirim ke alamat" saat pembayaran di kasir untuk membuatnya.');
    renderServerPager(el('delivery-pagination'), json.meta, { noun: 'DO', onPage: (page) => { state.page = page; load(); } });
  } catch (error) {
    if (request !== state.request) return;
    message(`Gagal memuat data: ${error.message}`);
    renderServerPager(el('delivery-pagination'), null);
  }
}

const post = async (d, action, values) => (await apiRequest(`/deliveries/${d.id}/${action}`, { method: 'POST', body: JSON.stringify(values) })).data;

async function photoBody(values) {
  const body = new FormData();
  if (values.received_by) body.append('received_by', values.received_by);
  if (values.photo) {
    let blob;
    try {
      blob = await shrinkImage(values.photo, 1280);
    } catch {
      const error = new Error('Foto tidak bisa dibaca.');
      error.errors = { photo: ['Pakai foto JPG, PNG, atau WebP.'] };
      throw error;
    }
    body.append('photo', blob, 'bukti.jpg');
  }
  return body;
}
const postPhoto = async (d, action, values) => (await apiRequest(`/deliveries/${d.id}/${action}`, { method: 'POST', body: await photoBody(values) })).data;
const PHOTO = { name: 'photo', label: 'Foto bukti', type: 'file', accept: 'image/jpeg,image/png,image/webp' };

const ACTIONS = {
  ship: (d) => Dialog.form({
    title: `Berangkatkan ${d.delivery_number}`,
    description: `Ke ${d.recipient_name}, ${d.address}`,
    submitLabel: 'Berangkatkan',
    fields: [{ name: 'driver_name', label: 'Nama driver', required: true, maxlength: 100 }],
    values: { driver_name: d.driver_name ?? '' },
    onSubmit: (values) => post(d, 'ship', values),
  }),
  deliver: (d) => Dialog.form({
    title: `Selesaikan ${d.delivery_number}`,
    description: 'Isi setelah barang diterima. Kalau pengiriman gagal, buka Detail lalu pilih Tandai Gagal.',
    submitLabel: 'Tandai Terkirim',
    fields: [
      { name: 'received_by', label: 'Diterima oleh', required: true, maxlength: 100 },
      { ...PHOTO, hint: 'Boleh menyusul lewat Detail.' },
    ],
    values: { received_by: d.recipient_name },
    onSubmit: (values) => postPhoto(d, 'deliver', values),
  }),
  fail: (d) => Dialog.form({
    title: `${d.delivery_number} gagal dikirim`,
    description: 'DO bisa dijadwalkan ulang setelah ini.',
    submitLabel: 'Tandai Gagal',
    fields: [{ name: 'reason', label: 'Alasan', type: 'textarea', required: true, maxlength: 255, placeholder: 'Contoh: rumah kosong, tidak bisa dihubungi' }],
    onSubmit: (values) => post(d, 'fail', values),
  }),
  reschedule: (d) => Dialog.form({
    title: `Jadwalkan ulang ${d.delivery_number}`,
    submitLabel: 'Simpan Jadwal',
    fields: [{ name: 'scheduled_date', label: 'Jadwal kirim baru', type: 'date', required: true, min: today() }],
    values: { scheduled_date: today() },
    onSubmit: (values) => post(d, 'reschedule', values),
  }),
  edit: (d) => Dialog.form({
    title: `Ubah ${d.delivery_number}`,
    fields: addressFields(),
    values: d,
    onSubmit: async (values) => (await apiRequest(`/deliveries/${d.id}`, { method: 'PUT', body: JSON.stringify(values) })).data,
  }),
  proof: (d) => Dialog.form({
    title: d.proof_url ? 'Ganti Foto Bukti' : 'Unggah Foto Bukti',
    submitLabel: 'Unggah',
    fields: [{ ...PHOTO, required: true }],
    onSubmit: (values) => postPhoto(d, 'proof', values),
  }),
};

const DONE = {
  ship: 'sedang dikirim.', deliver: 'sudah terkirim.', fail: 'ditandai gagal.',
  reschedule: 'dijadwalkan ulang.', edit: 'diperbarui.', proof: 'punya foto bukti.',
};

async function run(action, d) {
  const result = await ACTIONS[action](d);
  if (!result) return;
  toast.success(`${result.delivery_number} ${DONE[action]}`);
  load();
}

async function detail(d) {
  const editable = can('sales.create');
  const actions = [{ label: 'Tutup', value: null }];
  if (editable && ['waiting', 'failed'].includes(d.status)) actions.push({ label: 'Ubah', value: 'edit' });
  if (editable && d.status === 'shipping') actions.push({ label: 'Tandai Gagal', value: 'fail', tone: 'danger' });
  if (editable && d.status === 'delivered') actions.push({ label: d.proof_url ? 'Ganti Foto' : 'Unggah Foto', value: 'proof' });
  if (d.status !== 'cancelled') actions.push({ label: 'Cetak Surat Jalan', tone: 'primary', keepOpen: true, onClick: () => { printDeliveryNote(d); } });

  const line = (label, value) => `<div class="flex gap-3"><dt class="w-24 shrink-0 text-fg-subtle">${label}</dt><dd class="font-semibold min-w-0 break-words">${value}</dd></div>`;
  const chosen = await Dialog.show({
    title: d.delivery_number,
    description: `Penjualan ${d.invoice_number}`,
    size: 'lg',
    actions,
    html: `
      <div class="grid gap-x-8 gap-y-5 md:grid-cols-2 items-start text-sm">
        <div class="space-y-5 min-w-0">
        <dl class="space-y-2">
          ${line('Status', badge(d.status))}
          ${line('Penerima', `${esc(d.recipient_name)}, <a class="underline" href="tel:${esc(d.phone.replace(/[^0-9+]/g, ''))}">${esc(d.phone)}</a>`)}
          ${line('Alamat', esc(d.address))}
          ${line('Jadwal', esc(dateOnly(d.scheduled_date)))}
          ${line('Driver', esc(d.driver_name ?? '-'))}
          ${d.notes ? line('Catatan', esc(d.notes)) : ''}
          ${d.received_by ? line('Diterima oleh', esc(d.received_by)) : ''}
        </dl>
        <div>
          <p class="font-bold mb-2">Barang</p>
          <ul class="divide-y divide-line border-y border-line">${d.items.map((i) => `<li class="flex justify-between gap-3 py-2"><span>${esc(i.name)}</span><span class="font-bold whitespace-nowrap">${esc(i.qty)} ${esc(i.unit ?? '')}</span></li>`).join('')}</ul>
        </div>
        </div>
        <div class="space-y-5 min-w-0">
        ${d.proof_url ? `<div><p class="font-bold mb-2">Foto bukti</p><a href="${esc(d.proof_url)}" target="_blank" rel="noopener"><img src="${esc(d.proof_url)}" alt="Foto bukti pengiriman ${esc(d.delivery_number)}" class="w-full max-h-72 object-contain rounded-xl bg-canvas"></a></div>` : ''}
        <div>
          <p class="font-bold mb-2">Riwayat</p>
          <ol class="space-y-2 text-xs">${d.logs.map((l) => `<li><span class="font-bold">${esc(deliveryLabel(l.status))}</span> <span class="text-fg-subtle">${esc(dateTime(l.at))}, ${esc(l.user ?? '-')}</span>${l.note ? `<p class="text-fg-muted">${esc(l.note)}</p>` : ''}</li>`).join('')}</ol>
        </div>
        </div>
      </div>`,
  });
  if (ACTIONS[chosen]) run(chosen, d);
}

const NOTE_CSS = `
  @page { margin: 14mm; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { color: #000; font: 12px/1.45 Arial, sans-serif; overflow-wrap: anywhere; }
  header { display: flex; justify-content: space-between; align-items: center; gap: 10mm; padding-bottom: 4mm; border-bottom: 2px solid #000; }
  header img { display: block; width: 34mm; height: auto; }
  h2 { font-size: 15px; text-align: right; }
  .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 10mm; margin: 5mm 0; }
  .meta b { display: block; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #000; padding: 2mm 3mm; text-align: left; }
  tr { break-inside: avoid; }
  .n { text-align: right; white-space: nowrap; }
  .sign { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10mm; margin-top: 10mm; text-align: center; break-inside: avoid; }
  .sign div { padding-top: 22mm; position: relative; }
  .sign span { position: absolute; top: 0; left: 0; right: 0; }
  .sign p { border-top: 1px solid #000; padding-top: 1mm; min-height: 6mm; }`;

/** Surat jalan sengaja tanpa harga. Ukuran kertas mengikuti printer. */
function printDeliveryNote(d) {
  const { storeName, storeLogo } = document.querySelector('[data-deliveries]').dataset;
  printDocument({
    title: `Surat Jalan ${d.delivery_number}`,
    css: NOTE_CSS,
    html: `
      <header><img src="${esc(storeLogo)}" width="800" height="278" alt="${esc(storeName)}"><div><h2>SURAT JALAN</h2>${esc(d.delivery_number)}</div></header>
      <div class="meta">
        <div>Kepada:<b>${esc(d.recipient_name)}</b>${esc(d.phone)}<br>${esc(d.address)}</div>
        <div>No. penjualan: ${esc(d.invoice_number)}<br>Jadwal kirim: ${esc(dateOnly(d.scheduled_date))}<br>Driver: ${esc(d.driver_name ?? '........................')}${d.notes ? `<br>Catatan: ${esc(d.notes)}` : ''}</div>
      </div>
      <table><thead><tr><th>No</th><th>Barang</th><th class="n">Jumlah</th></tr></thead>
        <tbody>${d.items.map((i, n) => `<tr><td>${n + 1}</td><td>${esc(i.name)}</td><td class="n">${esc(i.qty)} ${esc(i.unit ?? '')}</td></tr>`).join('')}</tbody></table>
      <div class="sign"><div><span>Disiapkan oleh</span><p></p></div><div><span>Driver</span><p>${esc(d.driver_name ?? '')}</p></div><div><span>Diterima oleh</span><p></p></div></div>`,
  });
}

function init() {
  if (!document.querySelector('[data-deliveries]')) return;
  state.search = el('delivery-search').value = new URLSearchParams(window.location.search).get('search') ?? '';
  const reload = () => { state.page = 1; load(); };
  el('delivery-tabs').addEventListener('click', (e) => {
    const button = e.target.closest('button[data-status]');
    if (button) { state.status = button.dataset.status; reload(); }
  });
  let timer;
  el('delivery-search').addEventListener('input', (e) => {
    clearTimeout(timer);
    timer = setTimeout(() => { state.search = e.target.value.trim(); reload(); }, 300);
  });
  el('delivery-table-body').addEventListener('click', (e) => {
    const button = e.target.closest('button[data-action]');
    if (!button) return;
    const row = state.rows.find((d) => String(d.id) === button.dataset.id);
    if (button.dataset.action === 'detail') detail(row); else run(button.dataset.action, row);
  });
  message('Memuat data...');
  load();
}

document.addEventListener('DOMContentLoaded', init);
