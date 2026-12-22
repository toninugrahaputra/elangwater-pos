// Harga grosir: hitungan untuk kasir dan form di halaman Skema Harga.
// Aturannya harus sama dengan App\Services\WholesaleService; server yang menentukan harga akhir.
import { apiRequest } from './api.js';
import { toast } from './dialog.js';

const cents = (value) => Math.round((Number(value) || 0) * 100);

/**
 * @param cart isi keranjang [{ product, qty }]
 * @param rule { enabled, min: {galon, karton}, units: {namaSatuan: kelompok} }
 * @returns {{ lines: {price:number, wholesale:boolean}[], hints: string[] }}
 */
export function priceCart(cart, rule) {
  const groupOf = (item) => rule?.units?.[item.product.unit];
  const cheaper = ({ product: p }) => cents(p.wholesale_price) > 0 && cents(p.wholesale_price) < cents(p.retail_price);
  const totals = {};
  if (rule?.enabled) {
    cart.forEach((item) => {
      const group = groupOf(item);
      if (group) totals[group] = (totals[group] ?? 0) + item.qty;
    });
  }
  const reached = (group) => totals[group] >= rule.min[group];

  const lines = cart.map((item) => {
    const group = groupOf(item);
    const wholesale = Boolean(group && group in totals && reached(group) && cheaper(item));
    return { price: Number(wholesale ? item.product.wholesale_price : item.product.retail_price) || 0, wholesale };
  });

  // Petunjuk hanya saat tinggal sedikit lagi dan memang ada barang yang jadi lebih murah.
  const hints = Object.keys(totals)
    .filter((group) => !reached(group) && rule.min[group] - totals[group] <= 3 && cart.some((item) => groupOf(item) === group && cheaper(item)))
    .map((group) => {
      const units = Object.keys(rule.units).filter((unit) => rule.units[unit] === group).join('/').toLowerCase();
      return `Tambah ${rule.min[group] - totals[group]} ${units} lagi untuk harga grosir.`;
    });
  return { lines, hints };
}

function init() {
  const form = document.getElementById('wholesale-form');
  if (!form) return;
  const errorBox = document.getElementById('wholesale-error');
  const submit = form.querySelector('button[type="submit"]');
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submit.disabled) return;
    submit.disabled = true;
    errorBox.hidden = true;
    try {
      await apiRequest('/pricing/wholesale', {
        method: 'PUT',
        body: JSON.stringify({
          enabled: form.elements.enabled.checked,
          min: { galon: form.elements.min_galon.value, karton: form.elements.min_karton.value },
          units: [...form.querySelectorAll('select[data-unit]')].map((s) => ({ name: s.dataset.unit, group: s.value || null })),
        }),
      });
      toast.success('Muat ulang halaman kasir yang sedang terbuka supaya aturan baru dipakai.', 'Aturan Grosir Disimpan');
    } catch (error) {
      errorBox.textContent = Object.values(error.errors || {})[0]?.[0] || error.message;
      errorBox.hidden = false;
    } finally {
      submit.disabled = false;
    }
  });
}

document.addEventListener('DOMContentLoaded', init);
