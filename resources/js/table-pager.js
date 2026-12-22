// Pagination sisi klien untuk daftar yang datanya sudah dimuat seluruhnya oleh app.js.
// Bekerja pada elemen yang sudah dirender, jadi filter halaman (yang mengatur
// style.display) tetap mencari di semua data, bukan hanya halaman yang sedang tampil.
// Halaman dengan pagination dari server (master-data, hutang, retur) tidak memakai ini.

const PAGERS = [
  { id: 'master-produk-table-body', perPage: 15, boxClass: 'px-6 pb-4' },
  { id: 'realtime-stock-table-body', perPage: 15 },
  { id: 'transfer-stock-table-body', perPage: 15 },
  { id: 'incoming-stock-table-body', perPage: 15 },
  { id: 'outgoing-stock-table-body', perPage: 15 },
  { id: 'kartu-stok-table-body', perPage: 15 },
  { id: 'customer-table-body', perPage: 15 },
  { id: 'supplier-table-body', perPage: 15 },
  { id: 'po-table-body', perPage: 15 },
  { id: 'keu-kas-table-body', perPage: 15 },
  { id: 'dash-min-stock-table-body', perPage: 10 },
  { id: 'pos-catalog-grid', perPage: 24 },
];

const HIDDEN = 'pager-hidden';
const BTN = 'px-3 py-1.5 rounded-lg border border-cream-dark text-xs font-bold hover:bg-cream disabled:opacity-40 disabled:cursor-not-allowed';

// Baris empty state atau galat hanya berisi satu sel/blok selebar tabel.
const isDataItem = (node) => (node.tagName === 'TR' ? node.cells.length > 1 : !node.classList.contains('col-span-full'));

export function attachPager(container, { perPage = 15, boxClass = '' } = {}) {
  if (!container || container.dataset.pagerBound) return;
  container.dataset.pagerBound = '1';

  const box = document.createElement('div');
  box.className = `hidden shrink-0 flex-col gap-2 sm:flex-row sm:items-center sm:justify-between pt-4 border-t border-cream-dark mt-2 ${boxClass}`;
  box.innerHTML = `
    <span class="text-xs text-zinc-500" data-pager-info aria-live="polite"></span>
    <div class="flex items-center gap-2">
      <button type="button" class="${BTN}" data-pager-prev>Sebelumnya</button>
      <span class="text-xs font-semibold text-zinc-600" data-pager-page></span>
      <button type="button" class="${BTN}" data-pager-next>Berikutnya</button>
    </div>`;
  (container.closest('.overflow-x-auto') || container).after(box);

  const info = box.querySelector('[data-pager-info]');
  const pageLabel = box.querySelector('[data-pager-page]');
  const prev = box.querySelector('[data-pager-prev]');
  const next = box.querySelector('[data-pager-next]');
  let page = 1;

  const toggleBox = (show) => {
    box.classList.toggle('hidden', !show);
    box.classList.toggle('flex', show);
  };

  const apply = () => {
    // Selama skeleton tampil, nomor halaman dipertahankan untuk data yang dimuat ulang.
    if (container.dataset.loading) {
      toggleBox(false);
      return;
    }
    const matched = Array.from(container.children).filter((node) => isDataItem(node) && node.style.display !== 'none');
    const lastPage = Math.max(1, Math.ceil(matched.length / perPage));
    page = Math.min(Math.max(page, 1), lastPage);
    const start = (page - 1) * perPage;
    matched.forEach((node, i) => node.classList.toggle(HIDDEN, i < start || i >= start + perPage));

    toggleBox(matched.length > perPage);
    info.textContent = `Menampilkan ${start + 1} sampai ${Math.min(start + perPage, matched.length)} dari ${matched.length} data`;
    pageLabel.textContent = `Halaman ${page} dari ${lastPage}`;
    prev.disabled = page <= 1;
    next.disabled = page >= lastPage;
  };

  const goto = (target) => {
    page = target;
    apply();
    if (container.scrollHeight > container.clientHeight) container.scrollTop = 0;
  };
  prev.addEventListener('click', () => goto(page - 1));
  next.addEventListener('click', () => goto(page + 1));

  new MutationObserver((mutations) => {
    const rendered = mutations.some((m) => m.type === 'childList');
    const filtered = mutations.some((m) => m.type === 'attributes' && m.target.parentElement === container);
    if (!rendered && !filtered) return;
    if (filtered && !rendered) page = 1;
    apply();
  }).observe(container, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });

  apply();
}

export function initPagers() {
  PAGERS.forEach(({ id, ...options }) => attachPager(document.getElementById(id), options));
}
