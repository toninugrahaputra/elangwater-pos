// Ekspor CSV dari halaman Laporan. Berkas dibuat server (stream); di sini hanya memilih data,
// menyaring, lalu mengunduh hasilnya. Pesan sukses baru muncul setelah berkas benar-benar diterima.
import { API_BASE_URL, apiRequest, getCookie } from './api.js';

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));
const el = (id) => document.getElementById(id);

const PURCHASE_STATUS = [['', 'Semua status'], ['pending', 'Menunggu'], ['completed', 'Diterima'], ['cancelled', 'Dibatalkan']];
const PAYABLE_STATUS = [['', 'Semua status'], ['unpaid', 'Belum dibayar'], ['partial', 'Dicicil'], ['overdue', 'Terlambat']];

// Daftar filter per dataset. `source` menunjuk endpoint daftar untuk mengisi pilihan.
const GROUPS = {
  penjualan: {
    title: 'Ekspor Data Penjualan',
    datasets: [
      { key: 'sales', label: 'Penjualan per barang', filters: ['date', 'status'], statuses: [['', 'Semua status'], ['completed', 'Selesai'], ['cancelled', 'Dibatalkan']] },
    ],
  },
  inventori: {
    title: 'Ekspor Data Inventori',
    datasets: [
      { key: 'products', label: 'Produk', filters: ['category_id'] },
      { key: 'stocks', label: 'Stok per gudang', filters: ['warehouse_id', 'category_id'] },
    ],
  },
  pembelian: {
    title: 'Ekspor Data Pembelian',
    datasets: [
      { key: 'purchases', label: 'Pembelian', filters: ['date', 'supplier_id', 'warehouse_id', 'status'], statuses: PURCHASE_STATUS },
      { key: 'payables', label: 'Hutang supplier', filters: ['date', 'supplier_id', 'status'], statuses: PAYABLE_STATUS },
      { key: 'purchase-returns', label: 'Retur pembelian', filters: ['date', 'supplier_id', 'warehouse_id'] },
    ],
  },
};

const SOURCES = {
  supplier_id: { path: '/suppliers', label: 'Supplier', all: 'Semua supplier' },
  warehouse_id: { path: '/warehouses', label: 'Gudang', all: 'Semua gudang' },
  category_id: { path: '/categories', label: 'Kategori', all: 'Semua kategori' },
};

const state = { group: null, options: {} };
const INPUT = 'field-input';

async function loadOptions(field) {
  if (state.options[field]) return state.options[field];
  try {
    const json = await apiRequest(`${SOURCES[field].path}?per_page=100`);
    state.options[field] = json.data.map((r) => [r.id, r.name]);
  } catch {
    state.options[field] = [];
  }
  return state.options[field];
}

async function renderFilters() {
  const dataset = currentDataset();
  const box = el('export-filters');
  const parts = [];

  for (const field of dataset.filters) {
    if (field === 'date') {
      parts.push(`
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-5">
          <div class="field"><label class="field-label">Dari tanggal</label><input type="date" name="date_from" class="${INPUT}"></div>
          <div class="field"><label class="field-label">Sampai tanggal</label><input type="date" name="date_to" class="${INPUT}"></div>
        </div>`);
    } else if (field === 'status') {
      parts.push(`
        <div class="field"><label class="field-label">Status</label>
          <select name="status" class="${INPUT}">${dataset.statuses.map(([v, l]) => `<option value="${v}">${l}</option>`).join('')}</select></div>`);
    } else {
      const options = await loadOptions(field);
      parts.push(`
        <div class="field"><label class="field-label">${SOURCES[field].label}</label>
          <select name="${field}" class="${INPUT}"><option value="">${SOURCES[field].all}</option>
            ${options.map(([id, name]) => `<option value="${esc(id)}">${esc(name)}</option>`).join('')}</select></div>`);
    }
  }
  box.innerHTML = parts.join('');
}

const currentDataset = () => GROUPS[state.group].datasets.find((d) => d.key === el('export-dataset').value);

function showError(text) {
  const p = el('export-error');
  p.textContent = text;
  p.classList.remove('hidden');
}

function openModal(group) {
  const cfg = GROUPS[group];
  if (!cfg) return;
  state.group = group;
  el('export-title').textContent = cfg.title;
  el('export-error').classList.add('hidden');
  el('export-dataset').innerHTML = cfg.datasets.map((d) => `<option value="${d.key}">${d.label}</option>`).join('');
  el('export-modal').classList.remove('hidden');
  renderFilters();
}

const closeModal = () => el('export-modal')?.classList.add('hidden');

async function submit(event) {
  event.preventDefault();
  el('export-error').classList.add('hidden');

  const params = new URLSearchParams();
  new FormData(event.target).forEach((value, key) => {
    if (value !== '' && key !== 'dataset') params.set(key, value);
  });
  const dataset = currentDataset();

  const button = el('export-submit');
  button.disabled = true;
  button.textContent = 'Menyiapkan berkas...';
  try {
    const response = await fetch(`${API_BASE_URL}/exports/${dataset.key}?${params}`, {
      credentials: 'include',
      headers: { Accept: 'text/csv, application/json', 'X-XSRF-TOKEN': getCookie('XSRF-TOKEN') },
    });

    if (!response.ok) {
      let message = `Ekspor gagal (HTTP ${response.status}).`;
      try {
        const body = await response.json();
        const first = body.errors ? Object.values(body.errors)[0]?.[0] : null;
        message = first || body.message || message;
      } catch { /* bukan JSON */ }
      showError(response.status === 403 ? 'Anda tidak memiliki izin untuk mengekspor data.' : message);
      return;
    }

    const blob = await response.blob();
    const disposition = response.headers.get('Content-Disposition') || '';
    const filename = (disposition.match(/filename="?([^";]+)"?/) || [])[1] || `${dataset.key}.csv`;

    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);

    closeModal();
    window.toast?.success(filename, 'Berkas diunduh');
  } catch (error) {
    showError(`Ekspor gagal: ${error.message}`);
  } finally {
    button.disabled = false;
    button.textContent = 'Unduh CSV';
  }
}

function init() {
  if (!el('export-modal')) return;
  el('export-dataset').addEventListener('change', renderFilters);
  el('export-form').addEventListener('submit', submit);
  window.exportOpen = openModal;
  window.exportClose = closeModal;
}

document.addEventListener('DOMContentLoaded', init);
