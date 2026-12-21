// Tampilan status data: skeleton (memuat), empty state (kosong), dan error.
// Dipakai bersama oleh app.js dan master-data.js. Wadah yang didukung:
//   - <tbody>: skeleton berupa baris tabel, jumlah kolom dibaca dari <thead> tabelnya.
//   - elemen lain (mis. grid kartu): skeleton berupa kartu.

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

const BAR_WIDTHS = ['w-3/4', 'w-1/2', 'w-2/3', 'w-5/6', 'w-1/3'];
const BAR = 'h-3 rounded bg-cream-dark';
const PULSE = 'animate-pulse motion-reduce:animate-none';
const SR_LOADING = '<span class="sr-only">Memuat data...</span>';

const toEl = (target) => (typeof target === 'string' ? document.getElementById(target) : target);

function columnCount(container) {
  const headCells = container.closest('table')?.querySelectorAll('thead th').length;
  return headCells || 4;
}

function skeletonRows(cols, rows = 5) {
  const body = Array.from({ length: rows }, (_, r) => `
    <tr class="${PULSE}" aria-hidden="true">
      ${Array.from({ length: cols }, (_, c) => (c === cols - 1 && cols > 2
        ? `<td class="py-4 px-4"><div class="${BAR} w-12 ml-auto"></div></td>`
        : `<td class="py-4 px-4"><div class="${BAR} ${BAR_WIDTHS[(r + c) % BAR_WIDTHS.length]}"></div></td>`)).join('')}
    </tr>`).join('');
  return `<tr class="sr-only"><td colspan="${cols}">${SR_LOADING}</td></tr>${body}`;
}

function skeletonCards(count = 8) {
  const card = `
    <div class="bg-white border border-cream-dark p-3 rounded-2xl space-y-3 ${PULSE}" aria-hidden="true">
      <div class="w-full aspect-square rounded-xl bg-cream-dark"></div>
      <div class="${BAR} w-1/3"></div>
      <div class="${BAR} w-5/6"></div>
      <div class="flex justify-between pt-2 border-t border-cream-dark/50">
        <div class="${BAR} w-1/3"></div>
        <div class="${BAR} w-1/4"></div>
      </div>
    </div>`;
  return `<div class="sr-only col-span-full">${SR_LOADING}</div>${card.repeat(count)}`;
}

function messageBlock({ icon, title, text, tone = 'muted' }) {
  const iconBox = tone === 'error' ? 'bg-red-50 text-red-500' : 'bg-cream-dark text-zinc-400';
  return `
    <div class="flex flex-col items-center justify-center text-center py-10 px-4 gap-1">
      <div class="w-12 h-12 rounded-full ${iconBox} flex items-center justify-center mb-2">
        <i data-lucide="${icon}" class="w-6 h-6"></i>
      </div>
      <p class="text-sm font-bold text-zinc-700">${esc(title)}</p>
      ${text ? `<p class="text-xs text-zinc-500 max-w-xs">${esc(text)}</p>` : ''}
    </div>`;
}

function setContent(container, { tbodyHtml, gridHtml }) {
  const isBody = container.tagName === 'TBODY';
  container.innerHTML = isBody ? tbodyHtml(columnCount(container)) : gridHtml;
  if (window.lucide) window.lucide.createIcons();
}

/** Tampilkan skeleton pada wadah (id atau elemen). */
export function showLoading(target, { rows = 5, cards = 8 } = {}) {
  const container = toEl(target);
  if (!container) return;
  container.dataset.loading = '1';
  container.setAttribute('aria-busy', 'true');
  container.innerHTML = container.tagName === 'TBODY'
    ? skeletonRows(columnCount(container), rows)
    : skeletonCards(cards);
}

/** Bersihkan wadah sebelum diisi data; mencabut penanda memuat. */
export function clearLoading(target) {
  const container = toEl(target);
  if (!container) return;
  delete container.dataset.loading;
  container.removeAttribute('aria-busy');
  container.innerHTML = '';
}

/** Tampilkan empty state. options: { icon, title, text }. */
export function showEmpty(target, { icon = 'inbox', title = 'Belum ada data', text = '' } = {}) {
  const container = toEl(target);
  if (!container) return;
  delete container.dataset.loading;
  container.removeAttribute('aria-busy');
  const html = messageBlock({ icon, title, text });
  setContent(container, {
    tbodyHtml: (cols) => `<tr><td colspan="${cols}">${html}</td></tr>`,
    gridHtml: `<div class="col-span-full">${html}</div>`,
  });
}

/** Tampilkan keadaan gagal memuat. */
export function showError(target, message = 'Terjadi kesalahan saat memuat data.', { title = 'Gagal memuat data' } = {}) {
  const container = toEl(target);
  if (!container) return;
  delete container.dataset.loading;
  container.removeAttribute('aria-busy');
  const html = messageBlock({ icon: 'alert-circle', title, text: message, tone: 'error' });
  setContent(container, {
    tbodyHtml: (cols) => `<tr><td colspan="${cols}">${html}</td></tr>`,
    gridHtml: `<div class="col-span-full">${html}</div>`,
  });
}

/** Ubah semua wadah yang masih menampilkan skeleton menjadi keadaan gagal. */
export function failPendingLoading(message) {
  document.querySelectorAll('[data-loading="1"]').forEach((el) => showError(el, message));
}

/** Tampilkan galat dari pemanggilan API; 403 dibedakan sebagai akses ditolak. */
export function showFetchError(target, error) {
  if (error?.status === 403) {
    showError(target, 'Anda tidak memiliki izin untuk melihat data ini.', { title: 'Akses ditolak' });
  } else {
    showError(target, error?.message);
  }
}
