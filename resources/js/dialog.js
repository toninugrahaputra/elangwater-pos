// Sistem modal dan toast terpusat pengganti SweetAlert2.
// Menyediakan Dialog.confirm, Dialog.form, Dialog.show, Dialog.close, dan toast.*.
// Memasang window.Dialog dan window.toast serta mengelola aksesibilitas modal statis (<x-dialog>).

export const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => (
  { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
));

const SIZE_CLASS = {
  sm: 'dlg-sm',
  confirm: 'dlg-sm',
  md: 'dlg-md',
  form: 'dlg-md',
  lg: 'dlg-lg',
  wide: 'dlg-lg',
};

const FOCUSABLE_SELECTOR = [
  'a[href]',
  'button:not([disabled])',
  'input:not([disabled]):not([type="hidden"])',
  'select:not([disabled])',
  'textarea:not([disabled])',
  '[tabindex]:not([tabindex="-1"])',
].join(',');

const ICONS = {
  question: '<svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>',
  x: '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
  success: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
  error: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>',
  warning: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
  info: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
};

const DEFAULT_TOAST_TITLES = {
  success: 'Berhasil',
  error: 'Terjadi Kesalahan',
  warning: 'Perhatian',
  info: 'Informasi',
};

let uidCounter = 0;
const nextId = (prefix = 'dlg') => `${prefix}-${++uidCounter}`;

// Stack of open dialogs (both dynamic and static).
const openStack = [];

function getFocusable(container) {
  return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter((node) => {
    if (node.disabled) return false;
    if (node.closest('.hidden')) return false;
    return true;
  });
}

function handleGlobalKeydown(event) {
  if (openStack.length === 0) return;
  const top = openStack[openStack.length - 1];
  const { backdrop, onCancel } = top;

  if (event.key === 'Escape') {
    event.preventDefault();
    event.stopPropagation();
    onCancel?.();
    return;
  }

  if (event.key === 'Tab') {
    const focusables = getFocusable(backdrop);
    if (focusables.length === 0) {
      event.preventDefault();
      return;
    }
    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement;

    if (event.shiftKey) {
      if (active === first || !backdrop.contains(active)) {
        event.preventDefault();
        last.focus();
      }
    } else if (active === last || !backdrop.contains(active)) {
      event.preventDefault();
      first.focus();
    }
  }
}

function syncInert() {
  const topBackdrop = openStack.length > 0 ? openStack[openStack.length - 1].backdrop : null;
  const children = Array.from(document.body?.children || []);

  children.forEach((child) => {
    const tag = child.tagName?.toUpperCase();
    if (tag === 'SCRIPT' || tag === 'STYLE' || child.id === 'toast-region') return;

    if (!topBackdrop) {
      if (child.dataset?.dlgInert === '1') {
        child.removeAttribute?.('inert');
        child.inert = false;
        delete child.dataset.dlgInert;
      }
      return;
    }

    if (child === topBackdrop) {
      if (child.dataset?.dlgInert === '1') {
        child.removeAttribute?.('inert');
        child.inert = false;
        delete child.dataset.dlgInert;
      }
      return;
    }

    if (!child.inert && child.dataset?.dlgInert !== '1') {
      child.dataset.dlgInert = '1';
      child.inert = true;
      child.setAttribute?.('inert', '');
    }
  });
}

function registerOpen(entry) {
  if (openStack.length === 0) {
    document.addEventListener('keydown', handleGlobalKeydown, true);
  }
  openStack.push(entry);
  syncInert();
}

function unregisterOpen(backdrop) {
  const idx = openStack.findIndex((item) => item.backdrop === backdrop);
  if (idx !== -1) openStack.splice(idx, 1);
  if (openStack.length === 0) {
    document.removeEventListener('keydown', handleGlobalKeydown, true);
  }
  syncInert();
}

function restoreFocus(el) {
  if (el && typeof el.focus === 'function' && document.contains(el)) {
    try { el.focus(); } catch { /* noop */ }
  }
}

function prefersReducedMotion() {
  return typeof window.matchMedia === 'function'
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function removeWithAnimation(backdrop, done) {
  if (!backdrop) { done?.(); return; }
  backdrop.classList.remove('dlg-entering');
  backdrop.classList.add('dlg-leaving');
  const delay = prefersReducedMotion() ? 150 : 150;
  setTimeout(() => {
    backdrop.remove();
    done?.();
  }, delay);
}

function mountDynamic({ size = 'md', role = 'dialog', labelledBy, describedBy, onCancel, build }) {
  const trigger = document.activeElement;
  const backdrop = document.createElement('div');
  backdrop.className = 'dlg-backdrop dlg-entering';
  backdrop.dataset.dlgDynamic = '1';

  const panel = document.createElement('div');
  panel.className = `dlg ${SIZE_CLASS[size] || 'dlg-md'}`;
  panel.setAttribute('role', role);
  panel.setAttribute('aria-modal', 'true');
  if (labelledBy) panel.setAttribute('aria-labelledby', labelledBy);
  if (describedBy) panel.setAttribute('aria-describedby', describedBy);

  backdrop.appendChild(panel);
  build(panel, backdrop);
  document.body.appendChild(backdrop);

  let closed = false;
  const close = (after) => {
    if (closed) return;
    closed = true;
    unregisterOpen(backdrop);
    removeWithAnimation(backdrop, () => {
      restoreFocus(trigger);
      after?.();
    });
  };

  backdrop.addEventListener('mousedown', (event) => {
    if (event.target === backdrop) {
      onCancel?.(close);
    }
  });

  registerOpen({ backdrop, onCancel: () => onCancel?.(close), close });
  return { backdrop, panel, close };
}

function confirm({
  title = 'Konfirmasi',
  text = '',
  confirmLabel = 'Ya, lanjutkan',
  cancelLabel = 'Batal',
  tone = 'default',
} = {}) {
  const isDanger = tone === 'danger';
  const titleId = nextId('dlg-title');
  const descId = text ? nextId('dlg-desc') : undefined;

  return new Promise((resolve) => {
    let resolved = false;
    const finish = (close, value) => {
      if (resolved) return;
      resolved = true;
      close(() => resolve(value));
    };

    const { panel, close } = mountDynamic({
      size: 'confirm',
      role: isDanger ? 'alertdialog' : 'dialog',
      labelledBy: titleId,
      describedBy: descId,
      onCancel: (closeFn) => finish(closeFn, false),
      build: (p) => {
        p.innerHTML = `
          <div class="dlg-confirm-body">
            <span class="dlg-confirm-icon ${isDanger ? 'dlg-confirm-icon-danger' : ''}">${isDanger ? ICONS.warning : ICONS.question}</span>
            <h2 id="${titleId}" class="dlg-title">${esc(title)}</h2>
            ${text ? `<p id="${descId}" class="dlg-desc">${esc(text)}</p>` : ''}
          </div>
          <div class="dlg-footer dlg-confirm-footer">
            <button type="button" data-dlg-cancel class="btn btn-secondary">${esc(cancelLabel)}</button>
            <button type="button" data-dlg-confirm class="btn ${isDanger ? 'btn-danger' : 'btn-primary'}">${esc(confirmLabel)}</button>
          </div>
        `;
      },
    });

    const cancelBtn = panel.querySelector('[data-dlg-cancel]');
    const confirmBtn = panel.querySelector('[data-dlg-confirm]');
    cancelBtn.addEventListener('click', () => finish(close, false));
    confirmBtn.addEventListener('click', () => finish(close, true));
    // Focus aman: tombol Batal.
    cancelBtn.focus();
  });
}

function renderFieldControl(f, value) {
  const id = nextId('field');
  const hintId = f.hint ? `${id}-hint` : null;
  const errorId = `${id}-error`;
  const attrs = [
    `id="${id}"`,
    `name="${esc(f.name)}"`,
    f.required ? 'required' : '',
    f.placeholder ? `placeholder="${esc(f.placeholder)}"` : '',
    f.disabled ? 'disabled' : '',
    f.readonly ? 'readonly' : '',
    f.maxlength ? `maxlength="${esc(f.maxlength)}"` : '',
    f.min !== undefined && f.min !== null ? `min="${esc(f.min)}"` : '',
    f.max !== undefined && f.max !== null ? `max="${esc(f.max)}"` : '',
    f.step !== undefined && f.step !== null ? `step="${esc(f.step)}"` : '',
    f.accept ? `accept="${esc(f.accept)}"` : '',
    f.autocomplete ? `autocomplete="${esc(f.autocomplete)}"` : '',
    hintId ? `aria-describedby="${hintId}" data-base-describedby="${hintId}"` : '',
  ].filter(Boolean).join(' ');

  let control = '';
  if (f.type === 'textarea') {
    control = `<textarea ${attrs} rows="${esc(f.rows ?? 3)}" class="field-input">${esc(value ?? '')}</textarea>`;
  } else if (f.type === 'select') {
    const options = (f.options || []).map((opt) => {
      const optVal = typeof opt === 'object' && opt !== null ? opt.value : opt;
      const optLabel = typeof opt === 'object' && opt !== null ? (opt.label ?? opt.value) : opt;
      const selected = String(optVal) === String(value ?? '') ? 'selected' : '';
      return `<option value="${esc(optVal)}" ${selected}>${esc(optLabel)}</option>`;
    }).join('');
    control = `<select ${attrs} class="field-input">${options}</select>`;
  } else if (f.type === 'file') {
    // Input asli menutupi kotak (transparan), jadi klik, tarik-lepas, dan keyboard tetap bawaan browser.
    const noun = String(f.accept || '').startsWith('image/') ? 'foto' : 'file';
    control = `
      <div class="field-file">
        <input type="file" ${attrs} class="field-input field-file-input">
        <div class="field-file-box" aria-hidden="true">
          <span class="field-file-button">Pilih ${noun}</span>
          <span class="field-file-name" data-noun="${noun}">Belum ada ${noun} dipilih</span>
        </div>
      </div>`;
  } else {
    const type = esc(f.type || 'text');
    control = `<input type="${type}" ${attrs} value="${esc(value ?? '')}" class="field-input">`;
  }

  return `
    <div class="field">
      <label class="field-label" for="${id}">${esc(f.label)}${f.required ? ' <span class="text-danger-text" aria-hidden="true">*</span>' : ''}</label>
      ${control}
      ${hintId ? `<p id="${hintId}" class="field-hint">${esc(f.hint)}</p>` : ''}
      <p id="${errorId}" data-error-for="${esc(f.name)}" class="field-error hidden"></p>
    </div>
  `;
}

document.addEventListener('change', (event) => {
  if (!event.target.matches?.('.field-file-input')) return;
  const box = event.target.nextElementSibling;
  const name = box.querySelector('.field-file-name');
  const { noun } = name.dataset;
  const file = event.target.files[0];
  name.textContent = file ? file.name : `Belum ada ${noun} dipilih`;
  name.classList.toggle('is-filled', Boolean(file));
  box.querySelector('.field-file-button').textContent = `${file ? 'Ganti' : 'Pilih'} ${noun}`;
});

function clearFormErrors(form) {
  const summary = form.querySelector('[data-dlg-summary-error]');
  if (summary) {
    summary.textContent = '';
    summary.classList.add('hidden');
  }
  form.querySelectorAll('[data-error-for]').forEach((p) => {
    p.textContent = '';
    p.classList.add('hidden');
  });
  form.querySelectorAll('.field-input').forEach((input) => {
    input.removeAttribute('aria-invalid');
    input.classList.remove('field-invalid');
    const baseDesc = input.getAttribute('data-base-describedby');
    if (baseDesc) {
      input.setAttribute('aria-describedby', baseDesc);
    } else {
      input.removeAttribute('aria-describedby');
    }
  });
}

function showFormErrors(form, error) {
  const summary = form.querySelector('[data-dlg-summary-error]');
  if (summary) {
    summary.textContent = error?.message || 'Gagal menyimpan data.';
    summary.classList.remove('hidden');
  }
  let firstInvalid = null;
  Object.entries(error?.errors || {}).forEach(([field, messages]) => {
    const msg = Array.isArray(messages) ? messages[0] : String(messages);
    const p = form.querySelector(`[data-error-for="${field}"]`);
    if (p) {
      p.textContent = msg;
      p.classList.remove('hidden');
      if (!p.id) p.id = nextId('field-error');
    }
    const input = form.querySelector(`[name="${field}"]`);
    if (input) {
      input.setAttribute('aria-invalid', 'true');
      input.classList.add('field-invalid');
      const described = [input.getAttribute('data-base-describedby'), p?.id].filter(Boolean).join(' ');
      if (described) input.setAttribute('aria-describedby', described);
      if (!firstInvalid) firstInvalid = input;
    }
  });
  firstInvalid?.focus();
}

function form({
  title = 'Form',
  description = '',
  size = 'form',
  fields = [],
  values = {},
  submitLabel = 'Simpan',
  cancelLabel = 'Batal',
  onSubmit = null,
} = {}) {
  const titleId = nextId('dlg-title');
  const descId = description ? nextId('dlg-desc') : undefined;
  const formId = nextId('dlg-form');

  return new Promise((resolve) => {
    let resolved = false;
    let submitting = false;

    const finish = (close, value) => {
      if (resolved) return;
      resolved = true;
      close(() => resolve(value));
    };

    const { panel, close } = mountDynamic({
      size,
      labelledBy: titleId,
      describedBy: descId,
      onCancel: (closeFn) => {
        if (submitting) return;
        finish(closeFn, null);
      },
      build: (p) => {
        p.innerHTML = `
          <div class="dlg-header">
            <div class="min-w-0">
              <h2 id="${titleId}" class="dlg-title">${esc(title)}</h2>
              ${description ? `<p id="${descId}" class="dlg-desc">${esc(description)}</p>` : ''}
            </div>
            <button type="button" data-dlg-close class="dlg-close" aria-label="Tutup">${ICONS.x}</button>
          </div>
          <form id="${formId}" class="flex flex-col flex-1 min-h-0" novalidate>
            <div class="dlg-body">
              <p data-dlg-summary-error class="field-summary-error hidden" role="alert"></p>
              ${fields.map((f) => renderFieldControl(f, values[f.name] ?? f.default ?? '')).join('')}
            </div>
            <div class="dlg-footer">
              <button type="button" data-dlg-cancel class="btn btn-secondary">${esc(cancelLabel)}</button>
              <button type="submit" data-dlg-submit class="btn btn-primary">${esc(submitLabel)}</button>
            </div>
          </form>
        `;
      },
    });

    const formEl = panel.querySelector(`#${formId}`);
    const submitBtn = panel.querySelector('[data-dlg-submit]');
    const cancelBtn = panel.querySelector('[data-dlg-cancel]');
    const closeBtn = panel.querySelector('[data-dlg-close]');

    const cancelHandler = () => {
      if (submitting) return;
      finish(close, null);
    };
    cancelBtn.addEventListener('click', cancelHandler);
    closeBtn.addEventListener('click', cancelHandler);

    formEl.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (submitting) return;
      clearFormErrors(formEl);

      const data = new FormData(formEl);
      const collected = {};
      const clientErrors = {};

      fields.forEach((f) => {
        const raw = data.get(f.name);
        if (f.type === 'file') {
          collected[f.name] = raw?.size ? raw : null;
          if (f.required && !raw?.size) clientErrors[f.name] = [`${f.label} wajib dipilih.`];
          return;
        }
        const trimmed = (raw ?? '').toString().trim();
        if (f.required && trimmed === '') {
          clientErrors[f.name] = [`${f.label} wajib diisi.`];
        }
        collected[f.name] = trimmed === '' && !f.required ? null : trimmed;
      });

      if (Object.keys(clientErrors).length > 0) {
        const err = new Error('Periksa kembali isian yang wajib diisi.');
        err.errors = clientErrors;
        showFormErrors(formEl, err);
        return;
      }

      if (typeof onSubmit === 'function') {
        submitting = true;
        submitBtn.disabled = true;
        cancelBtn.disabled = true;
        closeBtn.disabled = true;
        const originalLabel = submitBtn.textContent;
        submitBtn.textContent = 'Menyimpan...';
        try {
          const result = await onSubmit(collected);
          finish(close, result === undefined ? collected : result);
        } catch (error) {
          const normalized = error instanceof Error ? error : new Error(String(error?.message || error));
          if (error?.errors) normalized.errors = error.errors;
          showFormErrors(formEl, normalized);
        } finally {
          submitting = false;
          submitBtn.disabled = false;
          cancelBtn.disabled = false;
          closeBtn.disabled = false;
          submitBtn.textContent = originalLabel;
        }
      } else {
        finish(close, collected);
      }
    });

    // Fokus ke field pertama yang bisa diisi.
    const firstField = formEl.querySelector('.field-input:not([disabled])');
    (firstField || cancelBtn).focus();
  });
}

let activeShowClose = null;

function show({
  title = 'Informasi',
  description = '',
  html = '',
  size = 'form',
  actions = [{ label: 'Tutup', tone: 'secondary' }],
} = {}) {
  const titleId = nextId('dlg-title');
  const descId = description ? nextId('dlg-desc') : undefined;

  return new Promise((resolve) => {
    let resolved = false;
    const finish = (close, value = null) => {
      if (resolved) return;
      resolved = true;
      if (activeShowClose === closeCurrent) activeShowClose = null;
      close(() => resolve(value));
    };

    const { panel, close } = mountDynamic({
      size,
      labelledBy: titleId,
      describedBy: descId,
      onCancel: (closeFn) => finish(closeFn, null),
      build: (p) => {
        const footerBtns = (actions || []).map((a, idx) => {
          const toneClass = a.tone === 'primary'
            ? 'btn-primary'
            : (a.tone === 'danger' ? 'btn-danger' : 'btn-secondary');
          return `<button type="button" data-dlg-action="${idx}" class="btn ${toneClass}">${esc(a.label)}</button>`;
        }).join('');

        p.innerHTML = `
          <div class="dlg-header">
            <div class="min-w-0">
              <h2 id="${titleId}" class="dlg-title">${esc(title)}</h2>
              ${description ? `<p id="${descId}" class="dlg-desc">${esc(description)}</p>` : ''}
            </div>
            <button type="button" data-dlg-close class="dlg-close" aria-label="Tutup">${ICONS.x}</button>
          </div>
          <div class="dlg-body" data-dlg-content>${html}</div>
          ${footerBtns ? `<div class="dlg-footer">${footerBtns}</div>` : ''}
        `;
      },
    });

    const closeCurrent = () => finish(close, null);
    activeShowClose = closeCurrent;

    panel.querySelector('[data-dlg-close]').addEventListener('click', closeCurrent);
    (actions || []).forEach((a, idx) => {
      const btn = panel.querySelector(`[data-dlg-action="${idx}"]`);
      if (!btn) return;
      btn.addEventListener('click', () => {
        const ret = typeof a.onClick === 'function' ? a.onClick(closeCurrent) : undefined;
        if (ret !== false && !a.keepOpen) {
          finish(close, a.value ?? a.label);
        }
      });
    });

    if (window.lucide) window.lucide.createIcons();
    const firstFocusable = getFocusable(panel)[0];
    firstFocusable?.focus();
  });
}

function closeTop() {
  if (activeShowClose) {
    activeShowClose();
    return;
  }
  const top = openStack[openStack.length - 1];
  top?.onCancel?.();
}

// ── Toast notifications ───────────────────────────────────────────
function getToastRegion() {
  let region = document.getElementById('toast-region');
  if (!region) {
    region = document.createElement('div');
    region.id = 'toast-region';
    region.className = 'toast-region';
    region.setAttribute('aria-label', 'Notifikasi');
    document.body.appendChild(region);
  }
  return region;
}

function showToast(type, message, title) {
  const region = getToastRegion();
  const isError = type === 'error';
  // Error toast tetap tampil sampai ditutup manual (WCAG 2.2.2).
  const duration = isError ? null : 4000;
  const item = document.createElement('div');
  item.className = `toast toast-${type} toast-item toast-entering`;
  item.setAttribute('role', isError ? 'alert' : 'status');
  item.setAttribute('aria-live', isError ? 'assertive' : 'polite');

  const resolvedTitle = title || DEFAULT_TOAST_TITLES[type] || '';
  item.innerHTML = `
    <span class="toast-icon">${ICONS[type] || ICONS.info}</span>
    <div class="toast-content">
      ${resolvedTitle ? `<p class="toast-title">${esc(resolvedTitle)}</p>` : ''}
      ${message ? `<p class="toast-message">${esc(message)}</p>` : ''}
    </div>
    <button type="button" class="toast-close" aria-label="Tutup notifikasi">${ICONS.x}</button>
  `;

  region.appendChild(item);

  let timer = null;
  let remaining = duration;
  let startedAt = Date.now();
  let dismissed = false;

  const dismiss = () => {
    if (dismissed) return;
    dismissed = true;
    clearTimeout(timer);
    item.classList.remove('toast-entering');
    item.classList.add('toast-leaving');
    setTimeout(() => item.remove(), 150);
  };

  const startTimer = () => {
    if (duration === null || dismissed) return;
    startedAt = Date.now();
    timer = setTimeout(dismiss, remaining);
  };

  const pauseTimer = () => {
    if (duration === null || dismissed) return;
    clearTimeout(timer);
    remaining = Math.max(0, remaining - (Date.now() - startedAt));
  };

  item.addEventListener('mouseenter', pauseTimer);
  item.addEventListener('mouseleave', startTimer);
  item.addEventListener('focusin', pauseTimer);
  item.addEventListener('focusout', startTimer);
  item.querySelector('.toast-close').addEventListener('click', dismiss);

  startTimer();
  return dismiss;
}

const FLASH_TOAST_KEY = 'elang.flash_toast';

function consumeFlashToast() {
  try {
    const raw = window.sessionStorage?.getItem(FLASH_TOAST_KEY);
    if (!raw) return;
    window.sessionStorage.removeItem(FLASH_TOAST_KEY);
    const data = JSON.parse(raw);
    if (!data || (!data.message && !data.title)) return;
    const type = ['success', 'error', 'warning', 'info'].includes(data.type) ? data.type : 'info';
    showToast(type, data.message || '', data.title);
  } catch {
    // Ignore storage / parse errors in restricted browsing modes.
  }
}

export const toast = {
  success: (message, title) => showToast('success', message, title),
  error: (message, title) => showToast('error', message, title),
  warning: (message, title) => showToast('warning', message, title),
  info: (message, title) => showToast('info', message, title),
  flash: (type, message, title) => {
    try {
      window.sessionStorage?.setItem(FLASH_TOAST_KEY, JSON.stringify({ type, message, title }));
    } catch {
      // Ignore storage errors in restricted browsing modes.
    }
  },
};

// ── Aksesibilitas untuk modal statis (<x-dialog>) ─────────────────
const staticTriggers = new WeakMap();

function closeStaticDialog(backdrop) {
  const closeBtn = backdrop.querySelector('[data-dlg-close]');
  if (closeBtn) {
    closeBtn.click();
  }
  if (!backdrop.classList.contains('hidden')) {
    backdrop.classList.add('hidden');
  }
}

function syncStaticDialog(backdrop) {
  const isHidden = backdrop.classList.contains('hidden');
  const isRegistered = openStack.some((item) => item.backdrop === backdrop);

  if (!isHidden && !isRegistered) {
    if (backdrop.parentElement && backdrop.parentElement !== document.body) {
      document.body.appendChild(backdrop);
    }
    const prev = document.activeElement;
    if (prev && prev !== document.body && !backdrop.contains(prev)) {
      staticTriggers.set(backdrop, prev);
    }
    backdrop.classList.add('dlg-entering');
    registerOpen({
      backdrop,
      onCancel: () => closeStaticDialog(backdrop),
    });
    const focusables = getFocusable(backdrop);
    const firstInput = backdrop.querySelector('.field-input:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled])');
    const target = firstInput || focusables[0];
    if (target && !backdrop.contains(document.activeElement)) {
      target.focus();
    }
  } else if (isHidden && isRegistered) {
    backdrop.classList.remove('dlg-entering');
    unregisterOpen(backdrop);
    const trigger = staticTriggers.get(backdrop);
    staticTriggers.delete(backdrop);
    restoreFocus(trigger);
  }
}

function initStaticDialogs() {
  if (typeof MutationObserver === 'undefined') return;
  const bind = (backdrop) => {
    if (backdrop.dataset.dlgBound) return;
    backdrop.dataset.dlgBound = '1';
    if (backdrop.parentElement && backdrop.parentElement !== document.body) {
      document.body.appendChild(backdrop);
    }
    backdrop.addEventListener('mousedown', (event) => {
      if (event.target === backdrop) {
        closeStaticDialog(backdrop);
      }
    });
    const observer = new MutationObserver(() => syncStaticDialog(backdrop));
    observer.observe(backdrop, { attributes: true, attributeFilter: ['class'] });
    syncStaticDialog(backdrop);
  };

  document.querySelectorAll('.dlg-backdrop:not([data-dlg-dynamic])').forEach(bind);
  const bodyObserver = new MutationObserver((mutations) => {
    mutations.forEach((m) => {
      m.addedNodes.forEach((node) => {
        if (node.nodeType !== 1) return;
        if (node.matches?.('.dlg-backdrop:not([data-dlg-dynamic])')) bind(node);
        node.querySelectorAll?.('.dlg-backdrop:not([data-dlg-dynamic])').forEach(bind);
      });
    });
  });
  bodyObserver.observe(document.body, { childList: true, subtree: true });
}

export const Dialog = {
  confirm,
  form,
  show,
  close: closeTop,
};

if (typeof window !== 'undefined') {
  window.Dialog = Dialog;
  window.toast = toast;
  const boot = () => {
    initStaticDialogs();
    consumeFlashToast();
  };
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
}
