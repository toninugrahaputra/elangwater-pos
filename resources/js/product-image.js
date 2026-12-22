// Pemilih gambar di form produk. Foto dikecilkan di browser sebelum dikirim, supaya
// unggahan dari HP cepat dan jauh di bawah batas ukuran server.
import { apiFetch } from './api.js';

const el = (id) => document.getElementById(id);
const picked = { blob: null, removed: false, previewUrl: null, token: 0 };

function showPreview(src) {
  el('new-prod-image-preview').src = src || '';
  el('new-prod-image-preview').hidden = !src;
  el('new-prod-image-placeholder').hidden = Boolean(src);
  el('new-prod-image-remove').hidden = !src;
  el('new-prod-image-pick').textContent = src ? 'Ganti Gambar' : 'Pilih Gambar';
}

function showImageError(message) {
  const p = document.querySelector('#new-product-form [data-error-for="image"]');
  p.textContent = message;
  p.classList.toggle('hidden', !message);
}

function clearPicked() {
  if (picked.previewUrl) URL.revokeObjectURL(picked.previewUrl);
  picked.token += 1;
  Object.assign(picked, { blob: null, removed: false, previewUrl: null });
  el('new-prod-image').value = '';
  showImageError('');
}

/** Kecilkan foto di browser menjadi JPEG dengan sisi terpanjang maxSide piksel. */
export async function shrinkImage(file, maxSide = 1000) {
  const url = URL.createObjectURL(file);
  try {
    const img = new Image();
    img.src = url;
    await img.decode();
    const scale = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
    canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff'; // JPEG tidak mendukung transparansi
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));
    if (!blob) throw new Error('Gambar tidak bisa diproses.');
    return blob;
  } finally {
    URL.revokeObjectURL(url);
  }
}

async function onPick(event) {
  const file = event.target.files[0];
  if (!file) return;
  showImageError('');
  const token = ++picked.token;
  try {
    const blob = await shrinkImage(file);
    if (token !== picked.token) return; // modal ditutup atau gambar lain dipilih
    if (picked.previewUrl) URL.revokeObjectURL(picked.previewUrl);
    Object.assign(picked, { blob, removed: false, previewUrl: URL.createObjectURL(blob) });
    showPreview(picked.previewUrl);
  } catch {
    if (token === picked.token) showImageError('Gambar tidak bisa dibaca. Pakai JPG, PNG, atau WebP.');
  }
  event.target.value = '';
}

/** Siapkan pemilih untuk produk baru (tanpa argumen) atau produk yang diedit. */
export function resetProductImage(currentUrl = null) {
  clearPicked();
  showPreview(currentUrl);
}

/** Kirim perubahan gambar setelah produk tersimpan. Tidak melakukan apa pun bila tidak berubah. */
export async function saveProductImage(productId) {
  if (picked.blob) {
    const body = new FormData();
    body.append('image', picked.blob, 'produk.jpg');
    await apiFetch(`/products/${productId}/image`, { method: 'POST', body });
  } else if (picked.removed) {
    await apiFetch(`/products/${productId}/image`, { method: 'DELETE' });
  }
}

export function initProductImage() {
  if (!el('new-prod-image')) return;
  el('new-prod-image').addEventListener('change', onPick);
  el('new-prod-image-pick').addEventListener('click', () => el('new-prod-image').click());
  el('new-prod-image-remove').addEventListener('click', () => {
    clearPicked();
    picked.removed = true;
    showPreview(null);
    el('new-prod-image-pick').focus();
  });
}
