// Cetak dokumen lewat iframe, supaya hanya isinya yang tercetak dan ukuran halamannya bisa diatur sendiri.
let frame = null;

/**
 * @param {{title:string, css:string, html:string, width?:string, pageRule?:(heightPx:number)=>string}} options
 *   pageRule menerima tinggi isi untuk dokumen yang tinggi kertasnya mengikuti isi (struk).
 */
export function printDocument({ title, css, html, width = '210mm', pageRule }) {
  frame?.remove();
  frame = document.createElement('iframe');
  frame.setAttribute('aria-hidden', 'true');
  // Tetap dirender (bukan display:none) agar tingginya bisa diukur.
  frame.style.cssText = `position:fixed;left:-9999px;top:0;width:${width};height:10mm;border:0;`;
  document.body.appendChild(frame);

  const doc = frame.contentDocument;
  doc.title = title; // nama berkas saat disimpan sebagai PDF
  const style = doc.createElement('style');
  style.textContent = css;
  doc.head.appendChild(style);
  doc.body.innerHTML = html;
  if (pageRule) style.textContent += pageRule(doc.body.getBoundingClientRect().height);
  const current = frame;
  const print = () => {
    if (current !== frame) return; // sudah diganti cetakan lain
    current.contentWindow.focus();
    current.contentWindow.print();
  };
  // Gambar yang belum termuat akan tercetak kosong, jadi ditunggu dulu (paling lama 3 detik).
  const pending = [...doc.images].filter((img) => !img.complete);
  if (!pending.length) { print(); return; }
  const loaded = pending.map((img) => new Promise((done) => { img.onload = done; img.onerror = done; }));
  Promise.race([Promise.all(loaded), new Promise((done) => { setTimeout(done, 3000); })]).then(print);
}
