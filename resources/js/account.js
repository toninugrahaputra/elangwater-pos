// Halaman Ubah Kata Sandi. Aturan sebenarnya diperiksa server; pemeriksaan di sini hanya
// memberi umpan balik cepat. Respons 422 dari server ditampilkan di bawah kolom terkait.
import { apiRequest } from './api.js';
import { toast } from './dialog.js';

const el = (id) => document.getElementById(id);
const MIN_LENGTH = 8;

function clearErrors(form) {
  const summary = el('cp-error');
  summary.classList.add('hidden');
  summary.textContent = '';
  form.querySelectorAll('[data-error-for]').forEach((p) => {
    p.classList.add('hidden');
    p.textContent = '';
  });
  form.querySelectorAll('.field-input').forEach((i) => i.removeAttribute('aria-invalid'));
}

function showFieldError(form, field, message) {
  const p = form.querySelector(`[data-error-for="${field}"]`);
  const input = form.querySelector(`[name="${field}"]`);
  if (p) {
    p.textContent = message;
    p.classList.remove('hidden');
  }
  if (input) input.setAttribute('aria-invalid', 'true');
}

function showSummary(message) {
  const summary = el('cp-error');
  summary.textContent = message;
  summary.classList.remove('hidden');
}

/** Pemeriksaan cepat di browser; mengembalikan true bila boleh dikirim ke server. */
function precheck(form, values) {
  let valid = true;
  if (!values.current_password) {
    showFieldError(form, 'current_password', 'Kata sandi saat ini wajib diisi.');
    valid = false;
  }
  if (!values.password) {
    showFieldError(form, 'password', 'Kata sandi baru wajib diisi.');
    valid = false;
  } else if (values.password.length < MIN_LENGTH) {
    showFieldError(form, 'password', `Kata sandi baru minimal ${MIN_LENGTH} karakter.`);
    valid = false;
  }
  if (values.password && values.password !== values.password_confirmation) {
    showFieldError(form, 'password_confirmation', 'Konfirmasi kata sandi baru tidak cocok.');
    valid = false;
  }
  return valid;
}

async function submit(event) {
  event.preventDefault();
  const form = event.target;
  clearErrors(form);

  const data = new FormData(form);
  const values = {
    current_password: data.get('current_password') ?? '',
    password: data.get('password') ?? '',
    password_confirmation: data.get('password_confirmation') ?? '',
  };
  if (!precheck(form, values)) {
    form.querySelector('[aria-invalid="true"]')?.focus();
    return;
  }

  const button = el('cp-submit');
  button.disabled = true;
  try {
    const json = await apiRequest('/user/password', { method: 'PUT', body: JSON.stringify(values) });
    form.reset();
    form.querySelectorAll('[data-toggle-password]').forEach((b) => setVisible(b, false));
    toast.success(json.message || 'Kata sandi berhasil diubah.');
  } catch (error) {
    if (error.status === 422) {
      Object.entries(error.errors || {}).forEach(([field, messages]) => showFieldError(form, field, messages[0]));
      form.querySelector('[aria-invalid="true"]')?.focus();
    } else if (error.status === 429) {
      showSummary('Terlalu banyak percobaan. Tunggu sekitar satu menit lalu coba lagi.');
    } else if (error.status === 403) {
      showSummary('Akun Anda tidak aktif atau tidak diizinkan melakukan aksi ini.');
    } else {
      showSummary(`Gagal mengubah kata sandi: ${error.message}`);
    }
  } finally {
    button.disabled = false;
  }
}

function setVisible(button, visible) {
  const input = el(button.dataset.togglePassword);
  input.type = visible ? 'text' : 'password';
  button.textContent = visible ? 'Sembunyikan' : 'Tampilkan';
  button.setAttribute('aria-pressed', visible ? 'true' : 'false');
}

function init() {
  const form = el('change-password-form');
  if (!form) return;

  form.addEventListener('submit', submit);
  form.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => setVisible(button, button.getAttribute('aria-pressed') !== 'true'));
  });
}

document.addEventListener('DOMContentLoaded', init);
