// Label Indonesia untuk status dari database. Nilai di database dan API tetap bahasa Inggris.
const PURCHASE = {
  pending: ['Menunggu', 'bg-blue-100 text-blue-800'],
  completed: ['Diterima', 'bg-green-100 text-green-800'],
  cancelled: ['Dibatalkan', 'bg-zinc-200 text-zinc-700'],
};
const TRANSFER = {
  pending: ['Menunggu', 'bg-yellow-100 text-yellow-800'],
  approved: ['Disetujui', 'bg-blue-100 text-blue-800'],
  completed: ['Selesai', 'bg-green-100 text-green-800'],
  rejected: ['Ditolak', 'bg-red-100 text-red-800'],
  cancelled: ['Dibatalkan', 'bg-zinc-200 text-zinc-700'],
};
const UNKNOWN = ['Tidak diketahui', 'bg-zinc-200 text-zinc-700'];

export const purchaseStatus = (status) => PURCHASE[status] ?? UNKNOWN;
export const transferStatus = (status) => TRANSFER[status] ?? UNKNOWN;

// Dipakai skrip di laporan.blade.php.
window.purchaseStatusLabel = (status) => purchaseStatus(status)[0];
