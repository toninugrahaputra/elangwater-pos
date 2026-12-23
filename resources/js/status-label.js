// Label Indonesia untuk status dari database. Nilai di database dan API tetap bahasa Inggris.
const PURCHASE = {
  pending: ['Menunggu', 'bg-info-soft text-info-text'],
  completed: ['Diterima', 'bg-success-soft text-success-text'],
  cancelled: ['Dibatalkan', 'bg-sunken-hover text-fg-secondary'],
};
const TRANSFER = {
  pending: ['Menunggu', 'bg-warning-soft text-warning-text'],
  approved: ['Disetujui', 'bg-info-soft text-info-text'],
  completed: ['Selesai', 'bg-success-soft text-success-text'],
  rejected: ['Ditolak', 'bg-danger-soft text-danger-text'],
  cancelled: ['Dibatalkan', 'bg-sunken-hover text-fg-secondary'],
};
const UNKNOWN = ['Tidak diketahui', 'bg-sunken-hover text-fg-secondary'];

const PAYMENT = {
  unpaid: ['Belum dibayar', 'bg-sunken text-fg-secondary'],
  partial: ['Dicicil', 'bg-warning-soft text-warning-text'],
  paid: ['Lunas', 'bg-success-soft text-success-text'],
};
const OVERDUE = ['Terlambat', 'bg-danger-soft text-danger-text'];

/**
 * Status pembayaran sebuah pembelian. Hutang baru ada setelah barang diterima,
 * jadi PO pending dan cancelled mengembalikan null (tampilkan "-").
 */
export const paymentStatus = (purchase) => {
  if (purchase.status !== 'completed') return null;
  if (purchase.is_overdue) return OVERDUE;
  return PAYMENT[purchase.payment_status] ?? PAYMENT.unpaid;
};

export const purchaseStatus = (status) => PURCHASE[status] ?? UNKNOWN;
export const transferStatus = (status) => TRANSFER[status] ?? UNKNOWN;

// Dipakai skrip di laporan.blade.php.
window.purchaseStatusLabel = (status) => purchaseStatus(status)[0];
