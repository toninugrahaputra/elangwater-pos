// Pagination sisi klien untuk daftar yang datanya sudah dimuat seluruhnya oleh app.js.
// Bekerja pada elemen yang sudah dirender, jadi filter halaman (yang mengatur
// style.display) tetap mencari di semua data, bukan hanya halaman yang sedang tampil.
// Halaman dengan pagination dari server (master-data, hutang, retur) tidak memakai ini.

import { renderPager, saveTablePageSize, tablePageSize } from './pagination.js';

const PAGERS = [
  { id: 'master-produk-table-body', boxClass: 'pager-inset', noun: 'produk' },
  { id: 'realtime-stock-table-body' },
  { id: 'transfer-stock-table-body' },
  { id: 'incoming-stock-table-body' },
  { id: 'outgoing-stock-table-body' },
  { id: 'kartu-stok-table-body' },
  { id: 'supplier-table-body' },
  { id: 'po-table-body' },
  { id: 'keu-kas-table-body' },
  { id: 'dash-min-stock-table-body' },
  { id: 'pos-catalog-grid', sizes: [12, 24, 48], perPage: 24, noun: 'produk' },
];

const HIDDEN = 'pager-hidden';

// Baris empty state atau galat hanya berisi satu sel/blok selebar tabel.
const isDataItem = (node) => (node.tagName === 'TR' ? node.cells.length > 1 : !node.classList.contains('col-span-full'));

export function attachPager(container, { sizes, perPage, noun, boxClass = '' } = {}) {
  if (!container || container.dataset.pagerBound) return null;
  container.dataset.pagerBound = '1';

  const box = document.createElement('div');
  box.dataset.pagerClass = boxClass;
  box.hidden = true;
  (container.closest('.overflow-x-auto') || container).after(box);

  let page = 1;
  let size = perPage ?? tablePageSize();

  const goto = (target) => {
    page = target;
    apply();
    if (container.scrollHeight > container.clientHeight) container.scrollTop = 0;
  };

  const apply = () => {
    // Selama skeleton tampil, nomor halaman dipertahankan untuk data yang dimuat ulang.
    if (container.dataset.loading) {
      renderPager(box, null);
      return;
    }
    const matched = Array.from(container.children).filter((node) => isDataItem(node) && node.style.display !== 'none');
    const last = Math.max(1, Math.ceil(matched.length / size));
    page = Math.min(Math.max(page, 1), last);
    const start = (page - 1) * size;
    matched.forEach((node, i) => node.classList.toggle(HIDDEN, i < start || i >= start + size));

    renderPager(box, { page, last, total: matched.length, size }, {
      sizes,
      noun,
      onPage: goto,
      onSize: (newSize, newPage) => {
        size = newSize;
        if (!sizes) saveTablePageSize(newSize);
        goto(newPage);
      },
    });
  };

  new MutationObserver((mutations) => {
    const rendered = mutations.some((m) => m.type === 'childList');
    const filtered = mutations.some((m) => m.type === 'attributes' && m.target.parentElement === container);
    if (!rendered && !filtered) return;
    if (filtered && !rendered) page = 1;
    apply();
  }).observe(container, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });

  apply();
  return box;
}

// Tabel laporan dirender ulang seluruhnya tiap kali jenis atau tanggalnya berganti,
// jadi pagination dipasang lagi pada tabel yang baru dan yang lama dibuang.
const REPORT_BOXES = ['sales', 'inv', 'buy', 'cust', 'fin'].map((key) => `table-rep-${key}-container`);

function watchReport(container) {
  if (!container) return;
  let pager = null;
  const attach = () => {
    pager?.remove();
    pager = attachPager(container.querySelector('tbody')) ?? null;
  };
  new MutationObserver(attach).observe(container, { childList: true });
  attach();
}

export function initPagers() {
  REPORT_BOXES.forEach((id) => watchReport(document.getElementById(id)));
  PAGERS.forEach(({ id, ...options }) => attachPager(document.getElementById(id), options));
}
