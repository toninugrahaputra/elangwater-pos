// Layar penuh di halaman kasir: menu samping dan header disembunyikan, browser ikut layar penuh bila didukung.
// Keadaannya di <html data-pos-full>, gayanya di app.css.
const root = document.documentElement;
const isFull = () => 'posFull' in root.dataset;

function apply(full) {
  if (full) root.dataset.posFull = '';
  else delete root.dataset.posFull;
  const button = document.getElementById('pos-fullscreen');
  button.querySelector('[data-when="normal"]').hidden = full;
  button.querySelector('[data-when="full"]').hidden = !full;
}

// Tidak semua browser mendukung (iPhone) atau mengizinkan; tampilan tetap diluaskan tanpanya.
const enterBrowser = () => { root.requestFullscreen?.().catch(() => {}); };

function init() {
  const button = document.getElementById('pos-fullscreen');
  if (!button) return;

  button.addEventListener('click', () => {
    const full = !isFull();
    apply(full);
    if (full) enterBrowser();
    else if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
  });

  const receipt = document.getElementById('receipt-modal');
  document.addEventListener('fullscreenchange', () => {
    // Keluar lewat Esc: kembalikan tampilan. Dialog cetak juga bisa mengeluarkan browser dari
    // layar penuh; selama struk terbuka tampilannya dipertahankan.
    if (!document.fullscreenElement && isFull() && receipt?.classList.contains('hidden') !== false) apply(false);
  });
  // Setelah struk ditutup, masuk layar penuh lagi bila tadi dikeluarkan oleh dialog cetak.
  receipt?.addEventListener('click', (e) => {
    if (isFull() && !document.fullscreenElement && e.target.closest('[data-dlg-close], .btn-secondary')) enterBrowser();
  });
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
else init();
