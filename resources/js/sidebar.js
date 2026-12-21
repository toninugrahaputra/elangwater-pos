// Sidebar ciut di desktop: toggle (disimpan di localStorage), tooltip nama menu,
// dan flyout submenu untuk grup menu saat sidebar hanya menampilkan ikon.
// Di bawah 768px sidebar tetap drawer penuh, jadi semua perilaku ini dimatikan.

const STORAGE_KEY = 'elang.sidebar';
const HIDE_DELAY = 150;

const root = document.documentElement;
const desktop = window.matchMedia('(min-width: 768px)');

let tooltipEl = null;
let flyoutEl = null;
let flyoutOwner = null;
let hideTimer = null;

const sidebar = () => document.getElementById('main-sidebar');
const isCollapsed = () => desktop.matches && root.dataset.sidebar === 'collapsed';

const labelOf = (item) => item.querySelector('[data-nav-label]')?.textContent.trim() ?? '';

/* ---------- Tooltip ---------- */

function showTooltip(item) {
  const text = labelOf(item);
  if (!text) return;

  if (!tooltipEl) {
    tooltipEl = document.createElement('div');
    tooltipEl.className = 'nav-tooltip';
    tooltipEl.setAttribute('aria-hidden', 'true'); // nama sudah ada pada label tersembunyi
    document.body.appendChild(tooltipEl);
  }
  const rect = item.getBoundingClientRect();
  tooltipEl.textContent = text;
  tooltipEl.style.left = `${rect.right + 8}px`;
  tooltipEl.style.top = `${rect.top + rect.height / 2}px`;
  tooltipEl.dataset.open = '';
}

function hideTooltip() {
  if (tooltipEl) delete tooltipEl.dataset.open;
}

/* ---------- Flyout submenu ---------- */

function cancelHide() {
  clearTimeout(hideTimer);
}

function scheduleHide() {
  cancelHide();
  hideTimer = setTimeout(closeFlyout, HIDE_DELAY);
}

function closeFlyout({ restoreFocus = false } = {}) {
  cancelHide();
  if (!flyoutEl) return;
  const owner = flyoutOwner;
  flyoutEl.remove();
  flyoutEl = null;
  flyoutOwner = null;
  owner?.setAttribute('aria-expanded', 'false');
  if (restoreFocus) owner?.focus();
}

function openFlyout(button, { focusFirst = false } = {}) {
  if (flyoutOwner === button && flyoutEl) {
    cancelHide();
    return;
  }
  closeFlyout();
  hideTooltip();

  const group = button.closest('[data-nav-group]');
  // Menu yang disembunyikan oleh akses (display:none) tidak ikut ditampilkan.
  const links = [...(group?.querySelectorAll('[data-nav-submenu] a') ?? [])]
    .filter((a) => a.style.display !== 'none');
  if (links.length === 0) return;

  flyoutEl = document.createElement('div');
  flyoutEl.className = 'nav-flyout';
  flyoutEl.setAttribute('role', 'menu');

  const panel = document.createElement('div');
  const title = document.createElement('p');
  title.dataset.flyoutTitle = '';
  title.textContent = labelOf(button);
  panel.appendChild(title);

  links.forEach((source) => {
    const a = document.createElement('a');
    a.href = source.getAttribute('href');
    a.textContent = source.textContent.trim();
    a.setAttribute('role', 'menuitem');
    if (source.getAttribute('aria-current') === 'page') a.setAttribute('aria-current', 'page');
    panel.appendChild(a);
  });
  flyoutEl.appendChild(panel);
  document.body.appendChild(flyoutEl);

  const rect = button.getBoundingClientRect();
  const height = flyoutEl.offsetHeight;
  flyoutEl.style.left = `${rect.right}px`;
  flyoutEl.style.top = `${Math.max(8, Math.min(rect.top, window.innerHeight - height - 8))}px`;

  flyoutOwner = button;
  button.setAttribute('aria-haspopup', 'menu');
  button.setAttribute('aria-expanded', 'true');

  flyoutEl.addEventListener('mouseenter', cancelHide);
  flyoutEl.addEventListener('mouseleave', scheduleHide);
  flyoutEl.addEventListener('focusout', (e) => {
    if (!flyoutEl?.contains(e.relatedTarget) && e.relatedTarget !== flyoutOwner) closeFlyout();
  });
  flyoutEl.addEventListener('keydown', (e) => {
    const items = [...flyoutEl.querySelectorAll('a')];
    const index = items.indexOf(document.activeElement);
    if (e.key === 'Escape') {
      e.preventDefault();
      closeFlyout({ restoreFocus: true });
    } else if (e.key === 'ArrowDown') {
      e.preventDefault();
      items[(index + 1) % items.length].focus();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      items[(index - 1 + items.length) % items.length].focus();
    }
  });

  if (focusFirst) flyoutEl.querySelector('a')?.focus();
}

/* ---------- Toggle ---------- */

// Tombol toggle ada di header. Desktop: ciutkan/lebarkan. Mobile: buka/tutup drawer.
function applyToggleState() {
  const btn = document.querySelector('[data-sidebar-toggle]');
  if (!btn) return;

  let expanded;
  let label;
  if (desktop.matches) {
    expanded = root.dataset.sidebar !== 'collapsed';
    label = expanded ? 'Ciutkan menu samping' : 'Perluas menu samping';
  } else {
    expanded = !sidebar()?.classList.contains('-translate-x-full');
    label = expanded ? 'Tutup menu navigasi' : 'Buka menu navigasi';
  }
  btn.setAttribute('aria-expanded', String(expanded));
  btn.setAttribute('aria-label', label);
  btn.title = label;
}

function setCollapsed(collapsed) {
  root.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';
  try {
    localStorage.setItem(STORAGE_KEY, collapsed ? 'collapsed' : 'expanded');
  } catch (e) {
    // Penyimpanan tidak tersedia: status berlaku untuk sesi halaman ini saja.
  }
  hideTooltip();
  closeFlyout();
  applyToggleState();
}

/* ---------- Pemasangan ---------- */

function init() {
  const aside = sidebar();
  if (!aside) return;

  applyToggleState();

  // Tombol di header: desktop ciutkan/lebarkan, mobile buka/tutup drawer.
  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-sidebar-toggle]')) return;
    if (desktop.matches) {
      setCollapsed(root.dataset.sidebar !== 'collapsed');
    } else {
      window.toggleMobileSidebar?.();
      applyToggleState();
    }
  });

  // Drawer mobile bisa ditutup dari overlay: sinkronkan aria-expanded dari kelas sidebar.
  new MutationObserver(applyToggleState).observe(aside, { attributes: true, attributeFilter: ['class'] });

  // Grup menu: saat ciut, klik membuka flyout (bukan submenu inline yang tersembunyi).
  aside.addEventListener('click', (e) => {
    const groupBtn = e.target.closest('[data-nav-group-btn]');
    if (groupBtn && isCollapsed()) {
      e.preventDefault();
      e.stopImmediatePropagation();
      openFlyout(groupBtn, { focusFirst: e.detail === 0 });
    }
  }, true);

  aside.addEventListener('mouseover', (e) => {
    if (!isCollapsed()) return;
    const item = e.target.closest('[data-nav-item]');
    if (!item) return;
    if (item.matches('[data-nav-group-btn]')) {
      cancelHide();
      openFlyout(item);
    } else {
      closeFlyout();
      showTooltip(item);
    }
  });

  aside.addEventListener('mouseout', (e) => {
    const item = e.target.closest('[data-nav-item]');
    if (!item || item.contains(e.relatedTarget)) return;
    hideTooltip();
    if (item.matches('[data-nav-group-btn]') && flyoutOwner === item) scheduleHide();
  });

  aside.addEventListener('focusin', (e) => {
    if (!isCollapsed()) return;
    const item = e.target.closest('[data-nav-item]');
    if (item && !item.matches('[data-nav-group-btn]')) showTooltip(item);
  });
  aside.addEventListener('focusout', hideTooltip);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      hideTooltip();
      if (flyoutEl) closeFlyout({ restoreFocus: true });
    }
  });

  // Keluar dari layar desktop: bersihkan elemen mengambang.
  desktop.addEventListener('change', () => {
    hideTooltip();
    closeFlyout();
    applyToggleState();
  });
  aside.addEventListener('scroll', () => {
    hideTooltip();
    closeFlyout();
  }, true);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
