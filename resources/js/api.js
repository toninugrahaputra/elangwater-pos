// Helper request ke API. Dipakai bersama oleh app.js dan modul lain.
// Jalur relatif '/api' agar cookie sesi Sanctum terkirim ke host yang sama dengan halaman.
export const API_BASE_URL = '/api';

export function getCookie(name) {
  const match = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
  return match ? decodeURIComponent(match[2]) : null;
}

/**
 * Kirim request dan kembalikan seluruh JSON respons (termasuk meta paginasi).
 * Bila gagal, melempar Error dengan properti `status` dan `errors` (galat validasi 422).
 */
export async function apiRequest(endpoint, options = {}) {
  try {
    const response = await fetch(`${API_BASE_URL}${endpoint}`, {
      credentials: 'include', // Important for Sanctum session authentication
      headers: {
        // FormData: browser mengisi Content-Type sendiri beserta boundary-nya.
        ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
        'Accept': 'application/json',
        'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
        ...options.headers
      },
      ...options
    });

    // Handle authentication errors
    if (response.status === 401) {
      // Redirect to login page only if not already on the login page
      if (!window.location.pathname.endsWith('/login')) {
        window.location.href = '/login';
      }
      throw new Error('Unauthorized - Redirecting to login');
    }

    // Handle other HTTP errors. Status dan galat validasi disimpan pada error
    // agar pemanggil bisa menampilkan pesan dari API (mis. 422).
    if (!response.ok) {
      let errorMessage = `HTTP ${response.status}: ${response.statusText}`;
      let errorBag = null;
      try {
        const errorData = await response.json();
        errorMessage = errorData.message || errorMessage;
        errorBag = errorData.errors || null;
      } catch (e) {
        // Respons bukan JSON: pakai status text.
      }
      const error = new Error(errorMessage);
      error.status = response.status;
      error.errors = errorBag;
      throw error;
    }

    if (response.status === 204) {
      return null;
    }

    return await response.json();
  } catch (error) {
    // Network errors or our thrown errors
    console.error('API Error:', error);
    throw error;
  }
}

/**
 * Seperti apiRequest, tetapi langsung membuka pembungkus 'data' bila ada.
 */
export async function apiFetch(endpoint, options = {}) {
  const json = await apiRequest(endpoint, options);
  return json && Object.prototype.hasOwnProperty.call(json, 'data') ? json.data : json;
}

/**
 * Ambil semua halaman dari endpoint daftar yang memakai meta.last_page.
 * Endpoint tanpa meta dianggap satu halaman.
 */
export async function apiFetchAll(endpoint, perPage = 100) {
  const sep = endpoint.includes('?') ? '&' : '?';
  const rows = [];
  let page = 1;
  let lastPage = 1;
  do {
    const json = await apiRequest(`${endpoint}${sep}per_page=${perPage}&page=${page}`);
    const data = Array.isArray(json?.data) ? json.data : json?.data?.data;
    rows.push(...(data ?? []));
    lastPage = json?.meta?.last_page ?? json?.data?.meta?.last_page ?? 1;
    page += 1;
  } while (page <= lastPage);
  return rows;
}
