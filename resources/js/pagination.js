// Tampilan pagination bersama: dipakai daftar dari server (master-data, hutang, retur)
// dan daftar yang dibagi di browser (table-pager.js). Gaya ada di app.css (.pager*).

const SIZE_KEY = 'pager-size';
export const TABLE_SIZES = [10, 25, 50];

// SVG inline: Lucide baru mengganti <i> setelah createIcons(), sehingga ikon akan berkedip
// setiap kali halaman berganti.
const chevron = (d) => `<svg class="pager-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
const PREV = chevron('m15 18-6-6 6-6');
const NEXT = chevron('m9 18 6-6-6-6');
const number = (n) => Number(n).toLocaleString('id-ID');

/** Jumlah baris pilihan user untuk tabel, diingat di browser. */
export function tablePageSize() {
  try {
    const saved = Number(localStorage.getItem(SIZE_KEY));
    return TABLE_SIZES.includes(saved) ? saved : TABLE_SIZES[0];
  } catch {
    return TABLE_SIZES[0];
  }
}

export function saveTablePageSize(size) {
  try { localStorage.setItem(SIZE_KEY, String(size)); } catch { /* penyimpanan diblokir */ }
}

/** Deret nomor halaman; null berarti elipsis. Selalu 7 slot agar tombol tidak bergeser. */
export function pageItems(page, last) {
  const range = (a, b) => Array.from({ length: b - a + 1 }, (_, i) => a + i);
  if (last <= 7) return range(1, last);
  if (page <= 4) return [...range(1, 5), null, last];
  if (page >= last - 3) return [1, null, ...range(last - 4, last)];
  return [1, null, page - 1, page, page + 1, null, last];
}

function build(box) {
  box.className = `pager ${box.dataset.pagerClass || ''}`.trim();
  box.innerHTML = `
    <div class="pager-meta">
      <span data-pager-info aria-live="polite"></span>
      <label class="pager-size">Baris <select data-pager-size></select></label>
    </div>
    <nav class="pager-nav" aria-label="Navigasi halaman"></nav>`;
  box.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-page]');
    if (button && !button.disabled && !button.hasAttribute('aria-current')) box.pagerHandlers.onPage(Number(button.dataset.page));
  });
  box.querySelector('[data-pager-size]').addEventListener('change', (event) => {
    const size = Number(event.target.value);
    // Baris teratas yang sedang dilihat tetap berada di halaman yang dibuka.
    box.pagerHandlers.onSize(size, Math.floor((box.pagerFrom - 1) / size) + 1);
  });
}

/**
 * @param {HTMLElement|null} box
 * @param {{page:number,last:number,total:number,size:number}|null} info null menyembunyikan pagination
 * @param {{sizes?:number[],noun?:string,onPage:Function,onSize:Function}} options
 */
export function renderPager(box, info, { sizes = TABLE_SIZES, noun = 'data', onPage, onSize } = {}) {
  if (!box) return;
  if (!info || info.total <= sizes[0]) {
    box.hidden = true;
    return;
  }
  if (!box.pagerHandlers) build(box);
  box.pagerHandlers = { onPage, onSize };
  box.hidden = false;

  const { page, last, total, size } = info;
  const from = (page - 1) * size + 1;
  box.pagerFrom = from;
  box.querySelector('[data-pager-info]').textContent = `${number(from)}–${number(Math.min(from + size - 1, total))} dari ${number(total)} ${noun}`;
  const select = box.querySelector('[data-pager-size]');
  select.innerHTML = sizes.map((s) => `<option value="${s}">${s}</option>`).join('');
  select.value = String(size);

  const nav = box.querySelector('.pager-nav');
  const focused = nav.contains(document.activeElement) ? document.activeElement.dataset.role : null;
  nav.hidden = last <= 1;
  nav.innerHTML = [
    `<button type="button" class="pager-btn" data-role="prev" data-page="${page - 1}" aria-label="Halaman sebelumnya" ${page <= 1 ? 'disabled' : ''}>${PREV}</button>`,
    ...pageItems(page, last).map((p) => (p === null
      ? '<span class="pager-gap" aria-hidden="true">…</span>'
      : `<button type="button" class="pager-btn pager-num" data-role="num" data-page="${p}" aria-label="Halaman ${p}" ${p === page ? 'aria-current="page"' : ''}>${number(p)}</button>`)),
    `<span class="pager-compact">${number(page)} / ${number(last)}</span>`,
    `<button type="button" class="pager-btn" data-role="next" data-page="${page + 1}" aria-label="Halaman berikutnya" ${page >= last ? 'disabled' : ''}>${NEXT}</button>`,
  ].join('');

  // Tombol dirender ulang, jadi fokus keyboard dikembalikan ke posisi yang setara.
  if (focused) {
    const same = nav.querySelector(`[data-role="${focused}"]:not(:disabled)`);
    (focused === 'num' || !same ? nav.querySelector('[aria-current]') : same)?.focus();
  }
}

/** Pagination untuk respons API ber-meta Laravel. */
export function renderServerPager(box, meta, options) {
  renderPager(box, meta && {
    page: meta.current_page, last: meta.last_page, total: meta.total, size: Number(meta.per_page),
  }, {
    ...options,
    onSize: (size, page) => { saveTablePageSize(size); options.onPage(page); },
  });
}
