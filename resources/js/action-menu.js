// Menu titik tiga untuk baris tabel dengan 3 aksi atau lebih. Aksi utama tetap ditulis
// di barisnya; sisanya di sini. Memakai popover bawaan browser supaya tidak terpotong
// tabel yang bisa digeser, dan tertutup sendiri lewat Esc atau klik di luar.
import { esc } from './dialog.js';

const DOTS = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.75"/><circle cx="12" cy="12" r="1.75"/><circle cx="12" cy="19" r="1.75"/></svg>';
const ITEM_HEIGHT = 44;
const GAP = 4;

/**
 * @param {string} id unik di halaman
 * @param {string} label nama baris, dibaca pembaca layar
 * @param {Array<{text:string, attr:string, danger?:boolean}|false>} items attr berisi atribut data-* milik tombol
 */
export function actionMenu(id, label, items) {
  const shown = items.filter(Boolean);
  if (!shown.length) return '';
  return `<button type="button" class="action-menu-trigger" popovertarget="${esc(id)}" aria-label="Aksi lain untuk ${esc(label)}">${DOTS}</button>
    <div id="${esc(id)}" popover class="action-menu" data-count="${shown.length}">
      ${shown.map((i) => `<button type="button" ${i.attr} class="action-menu-item ${i.danger ? 'is-danger' : ''}">${esc(i.text)}</button>`).join('')}
    </div>`;
}

const openMenu = () => document.querySelector('.action-menu[data-open]');
const close = () => openMenu()?.hidePopover();

// beforetoggle tidak menggelembung, jadi didengarkan pada fase capture.
document.addEventListener('beforetoggle', (event) => {
  const menu = event.target;
  if (!menu.matches?.('.action-menu')) return;
  if (event.newState !== 'open') { delete menu.dataset.open; return; }
  const rect = document.querySelector(`[popovertarget="${menu.id}"]`).getBoundingClientRect();
  const height = Number(menu.dataset.count) * ITEM_HEIGHT + 10;
  const below = rect.bottom + GAP + height <= window.innerHeight;
  menu.style.top = `${below ? rect.bottom + GAP : Math.max(GAP, rect.top - GAP - height)}px`;
  menu.style.right = `${Math.max(GAP, document.documentElement.clientWidth - rect.right)}px`;
  menu.dataset.open = '1';
}, true);

// Ditutup sebelum aksinya berjalan, supaya fokus kembali ke tombol titik tiga setelah dialog selesai.
document.addEventListener('click', (event) => { if (event.target.closest?.('.action-menu-item')) close(); }, true);
document.addEventListener('scroll', close, true);
window.addEventListener('resize', close);
