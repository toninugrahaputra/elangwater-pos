// CRUD untuk halaman master: kategori, brand, satuan, dan gudang.
// Satu modul dipakai bersama; tiap halaman menandai elemen akarnya dengan data-master="...".
import { apiRequest } from './api.js';

const PER_PAGE = 10;

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

const can = (permission) => Array.isArray(window.userPermissions) && window.userPermissions.includes(permission);

const actionButtons = (cfg, row) => `
  ${can(`${cfg.perm}.edit`) ? `<button type="button" onclick="masterEdit(${row.id})" class="text-primary-dark hover:underline font-bold text-xs">Ubah</button>` : ''}
  ${can(`${cfg.perm}.delete`) ? `<button type="button" onclick="masterDelete(${row.id})" class="text-red-500 hover:text-red-700 font-bold text-xs ml-2">Hapus</button>` : ''}
`;

const ENTITIES = {
  category: {
    path: '/categories', perm: 'categories', title: 'Kategori', container: 'category-table-body', columns: 3,
    fields: [
      { name: 'name', label: 'Nama Kategori', type: 'text', required: true, max: 255 },
      { name: 'description', label: 'Deskripsi', type: 'textarea' },
    ],
    row: (cfg, r) => `
      <tr>
        <td class="py-3 px-4 font-semibold">${esc(r.name)}</td>
        <td class="py-3 px-4 text-zinc-500">${esc(r.description || '-')}</td>
        <td class="py-3 px-4">${esc(r.products_count ?? 0)}</td>
        <td class="py-3 px-4 text-right">${actionButtons(cfg, r)}</td>
      </tr>`,
  },
  brand: {
    path: '/brands', perm: 'brands', title: 'Brand', container: 'brand-table-body', columns: 3,
    fields: [
      { name: 'name', label: 'Nama Brand', type: 'text', required: true, max: 255 },
      { name: 'description', label: 'Deskripsi', type: 'textarea' },
    ],
    row: (cfg, r) => `
      <tr>
        <td class="py-3 px-4 font-semibold">${esc(r.name)}</td>
        <td class="py-3 px-4 text-zinc-500">${esc(r.description || '-')}</td>
        <td class="py-3 px-4">${esc(r.products_count ?? 0)}</td>
        <td class="py-3 px-4 text-right">${actionButtons(cfg, r)}</td>
      </tr>`,
  },
  unit: {
    path: '/units', perm: 'units', title: 'Satuan', container: 'unit-table-body', columns: 2,
    fields: [
      { name: 'name', label: 'Nama Satuan', type: 'text', required: true, max: 50 },
      { name: 'symbol', label: 'Singkatan', type: 'text', required: true, max: 10 },
    ],
    row: (cfg, r) => `
      <tr>
        <td class="py-3 px-4 font-semibold">${esc(r.name)}</td>
        <td class="py-3 px-4 text-zinc-500">${esc(r.symbol)}</td>
        <td class="py-3 px-4 text-right">${actionButtons(cfg, r)}</td>
      </tr>`,
  },
  warehouse: {
    path: '/warehouses', perm: 'warehouses', title: 'Gudang', container: 'warehouse-grid', grid: true,
    fields: [
      { name: 'code', label: 'Kode Gudang', type: 'text', required: true, max: 50 },
      { name: 'name', label: 'Nama Gudang', type: 'text', required: true, max: 255 },
      { name: 'address', label: 'Alamat', type: 'textarea' },
      { name: 'pic', label: 'Penanggung Jawab (PIC)', type: 'text', max: 100 },
      { name: 'phone', label: 'Telepon', type: 'text', max: 20 },
    ],
    row: (cfg, r) => `
      <div class="bg-white border border-cream-dark p-5 rounded-2xl shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold text-zinc-400 font-mono">${esc(r.code)}</span>
          <i data-lucide="home" class="w-5 h-5 text-primary-dark"></i>
        </div>
        <h3 class="font-extrabold text-base">${esc(r.name)}</h3>
        <p class="text-xs text-zinc-500">${esc(r.address || '-')}</p>
        <div class="border-t border-cream-dark pt-3 text-xs space-y-1 text-zinc-500 font-semibold">
          <div class="flex justify-between"><span>PIC</span><span class="text-zinc-700">${esc(r.pic || '-')}</span></div>
          <div class="flex justify-between"><span>Telepon</span><span class="text-zinc-700">${esc(r.phone || '-')}</span></div>
        </div>
        <div class="text-right">${actionButtons(cfg, r)}</div>
      </div>`,
  },
};

const state = { cfg: null, rows: [], meta: null, page: 1, search: '', editingId: null };

const el = (id) => document.getElementById(id);

function showMessage(container, html, cfg) {
  const span = cfg.grid ? 'col-span-full' : '';
  container.innerHTML = cfg.grid
    ? `<div class="${span} text-center text-xs text-zinc-500 py-8">${html}</div>`
    : `<tr><td colspan="${cfg.columns + 1}" class="py-8 px-4 text-center text-xs text-zinc-500">${html}</td></tr>`;
}

async function load() {
  const { cfg } = state;
  const container = el(cfg.container);
  if (!container) return;

  showMessage(container, 'Memuat data...', cfg);

  try {
    const params = new URLSearchParams({ page: state.page, per_page: PER_PAGE });
    if (state.search) params.set('search', state.search);

    const json = await apiRequest(`${cfg.path}?${params}`);
    state.rows = Array.isArray(json.data) ? json.data : (json.data?.data ?? []);
    state.meta = json.meta ?? null;

    // Bila halaman terakhir kosong setelah penghapusan, mundur satu halaman.
    if (state.rows.length === 0 && state.page > 1) {
      state.page -= 1;
      return load();
    }

    if (state.rows.length === 0) {
      showMessage(container, state.search ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data.', cfg);
    } else {
      container.innerHTML = state.rows.map((r) => cfg.row(cfg, r)).join('');
    }
    renderPagination();
    if (window.lucide) window.lucide.createIcons();
  } catch (error) {
    if (error.status === 403) {
      showMessage(container, 'Anda tidak memiliki izin untuk melihat data ini.', cfg);
    } else {
      showMessage(container, `Gagal memuat data: ${esc(error.message)}`, cfg);
    }
    renderPagination(true);
  }
}

function renderPagination(hide = false) {
  const box = el('master-pagination');
  if (!box) return;
  const m = state.meta;
  if (hide || !m || m.total === 0) {
    box.innerHTML = '';
    return;
  }
  const prevDisabled = m.current_page <= 1 ? 'disabled' : '';
  const nextDisabled = m.current_page >= m.last_page ? 'disabled' : '';
  const btn = 'px-3 py-1.5 rounded-lg border border-cream-dark text-xs font-bold hover:bg-cream disabled:opacity-40 disabled:cursor-not-allowed';
  box.innerHTML = `
    <span class="text-xs text-zinc-500">Menampilkan ${esc(m.from ?? 0)} sampai ${esc(m.to ?? 0)} dari ${esc(m.total)} data</span>
    <div class="flex items-center gap-2">
      <button type="button" class="${btn}" ${prevDisabled} onclick="masterGoto(${m.current_page - 1})">Sebelumnya</button>
      <span class="text-xs font-semibold text-zinc-600">Halaman ${esc(m.current_page)} dari ${esc(m.last_page)}</span>
      <button type="button" class="${btn}" ${nextDisabled} onclick="masterGoto(${m.current_page + 1})">Berikutnya</button>
    </div>`;
}

const INPUT_CLASS = 'bg-cream border border-cream-dark rounded-xl px-3 py-2 w-full text-sm focus:outline-none focus:ring-1 focus:ring-primary focus:bg-white';

function buildForm(values = {}) {
  el('master-form-fields').innerHTML = state.cfg.fields.map((f) => {
    const value = esc(values[f.name] ?? '');
    const input = f.type === 'textarea'
      ? `<textarea name="${f.name}" rows="3" class="${INPUT_CLASS}">${value}</textarea>`
      : `<input type="text" name="${f.name}" value="${value}" ${f.max ? `maxlength="${f.max}"` : ''} ${f.required ? 'required' : ''} class="${INPUT_CLASS}">`;
    return `
      <div>
        <label class="text-xs font-bold text-zinc-500 block mb-1">${esc(f.label)}${f.required ? ' <span class="text-red-500">*</span>' : ''}</label>
        ${input}
        <p data-error-for="${f.name}" class="text-[11px] text-red-600 mt-1 hidden"></p>
      </div>`;
  }).join('');
}

function clearErrors() {
  const summary = el('master-form-error');
  summary.classList.add('hidden');
  summary.textContent = '';
  document.querySelectorAll('#master-form [data-error-for]').forEach((p) => {
    p.classList.add('hidden');
    p.textContent = '';
  });
}

function showErrors(error) {
  const summary = el('master-form-error');
  summary.textContent = error.message;
  summary.classList.remove('hidden');
  Object.entries(error.errors || {}).forEach(([field, messages]) => {
    const p = document.querySelector(`#master-form [data-error-for="${field}"]`);
    if (p) {
      p.textContent = messages[0];
      p.classList.remove('hidden');
    }
  });
}

function openModal(title, values) {
  clearErrors();
  buildForm(values);
  el('master-modal-title').textContent = title;
  el('master-modal').classList.remove('hidden');
  el('master-form').querySelector('input, textarea')?.focus();
}

function closeModal() {
  el('master-modal')?.classList.add('hidden');
  state.editingId = null;
}

async function submitForm(event) {
  event.preventDefault();
  clearErrors();

  const { cfg } = state;
  const form = new FormData(event.target);
  const body = {};
  cfg.fields.forEach((f) => {
    const value = (form.get(f.name) ?? '').toString().trim();
    body[f.name] = value === '' && !f.required ? null : value;
  });

  const submit = el('master-submit');
  submit.disabled = true;
  try {
    const editing = state.editingId !== null;
    await apiRequest(editing ? `${cfg.path}/${state.editingId}` : cfg.path, {
      method: editing ? 'PUT' : 'POST',
      body: JSON.stringify(body),
    });
    closeModal();
    await load();
    window.Swal?.fire({ icon: 'success', title: 'Berhasil', text: `${cfg.title} berhasil disimpan.`, timer: 1600, showConfirmButton: false });
  } catch (error) {
    if (error.status === 422) {
      showErrors(error);
    } else {
      showErrors(new Error(error.status === 403 ? 'Anda tidak memiliki izin untuk aksi ini.' : error.message));
    }
  } finally {
    submit.disabled = false;
  }
}

async function remove(id) {
  const { cfg } = state;
  const row = state.rows.find((r) => r.id === id);
  const label = row ? (row.name || row.code) : '';

  const answer = await window.Swal.fire({
    icon: 'warning',
    title: `Hapus ${cfg.title.toLowerCase()}?`,
    text: label ? `"${label}" akan dihapus permanen.` : undefined,
    showCancelButton: true,
    confirmButtonText: 'Hapus',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#dc2626',
  });
  if (!answer.isConfirmed) return;

  try {
    await apiRequest(`${cfg.path}/${id}`, { method: 'DELETE' });
    await load();
    window.Swal.fire({ icon: 'success', title: 'Berhasil', text: `${cfg.title} berhasil dihapus.`, timer: 1600, showConfirmButton: false });
  } catch (error) {
    // 422: pesan dari API menjelaskan data masih dipakai.
    window.Swal.fire({ icon: 'error', title: `${cfg.title} tidak dapat dihapus`, text: error.message });
  }
}

function init() {
  const root = document.querySelector('[data-master]');
  const cfg = root && ENTITIES[root.dataset.master];
  if (!cfg) return;

  state.cfg = cfg;

  let timer = null;
  el('master-search')?.addEventListener('input', (e) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
      state.search = e.target.value.trim();
      state.page = 1;
      load();
    }, 300);
  });

  el('master-form')?.addEventListener('submit', submitForm);

  window.masterOpenCreate = () => {
    state.editingId = null;
    openModal(`Tambah ${cfg.title}`);
  };
  window.masterEdit = (id) => {
    const row = state.rows.find((r) => r.id === id);
    if (!row) return;
    state.editingId = id;
    openModal(`Ubah ${cfg.title}`, row);
  };
  window.masterDelete = remove;
  window.masterCloseModal = closeModal;
  window.masterGoto = (page) => {
    state.page = Math.max(1, page);
    load();
  };

  load();
}

document.addEventListener('DOMContentLoaded', init);
