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
  frame.contentWindow.focus();
  frame.contentWindow.print();
}
