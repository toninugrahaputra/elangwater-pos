<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Purchase;
use App\Models\SupplierPayment;
use App\Repositories\PurchaseRepositoryInterface;
use App\Repositories\SupplierPaymentRepositoryInterface;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hutang ke supplier. Tidak ada kolom saldo:
 *
 *   hutang pembelian = total - sum(supplier_payments.amount) - sum(purchase_return_items.amount)
 *
 * Kolom purchases.payment_status hanyalah turunan (unpaid, partial, paid) yang
 * diperbarui di sini setelah pembayaran atau retur, agar daftar bisa disaring di SQL.
 */
class PayableService
{
    public function __construct(
        protected PurchaseRepositoryInterface $purchases,
        protected SupplierPaymentRepositoryInterface $payments,
    ) {
    }

    /**
     * Pembayaran dibuat dalam satu transaksi dengan baris pembelian terkunci, sehingga
     * dua pembayaran bersamaan tidak bisa sama-sama lolos cek "tidak melebihi sisa hutang".
     */
    public function pay(int $purchaseId, array $data, int $userId): SupplierPayment
    {
        return DB::transaction(function () use ($purchaseId, $data, $userId) {
            $purchase = $this->purchases->findForUpdate($purchaseId);
            abort_if(! $purchase, 404, 'Pembelian tidak ditemukan.');

            if ($purchase->status !== Purchase::STATUS_COMPLETED) {
                throw new BusinessRuleException('Hanya pembelian yang sudah diterima yang bisa dibayar.');
            }

            $amount = Money::toCents($data['amount']);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran harus lebih dari nol.']);
            }

            $outstanding = $purchase->payableCents()['outstanding'];
            if ($outstanding <= 0) {
                throw new BusinessRuleException("Pembelian {$purchase->invoice_number} sudah lunas.");
            }
            if ($amount > $outstanding) {
                throw ValidationException::withMessages([
                    'amount' => 'Jumlah pembayaran ('.Money::rupiah($amount).') melebihi sisa hutang ('.Money::rupiah($outstanding).').',
                ]);
            }

            $payment = $this->payments->create([
                'purchase_id' => $purchase->id,
                'paid_at' => $data['paid_at'] ?? now(),
                'amount' => Money::fromCents($amount),
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $this->refreshPaymentStatus($purchase);

            return $payment->load('creator:id,name');
        });
    }

    /** Hitung ulang payment_status dari pembayaran dan retur. Juga dipanggil oleh retur pembelian. */
    public function refreshPaymentStatus(Purchase $purchase): void
    {
        // Hapus nilai withSum lama agar dihitung ulang dari database.
        unset($purchase->paid_total, $purchase->returned_total);

        if ($purchase->status !== Purchase::STATUS_COMPLETED) {
            $status = Purchase::PAYMENT_UNPAID;
        } else {
            $c = $purchase->payableCents();
            $status = match (true) {
                $c['outstanding'] <= 0 => Purchase::PAYMENT_PAID,
                $c['paid'] + $c['returned'] > 0 => Purchase::PAYMENT_PARTIAL,
                default => Purchase::PAYMENT_UNPAID,
            };
        }

        if ($purchase->payment_status !== $status) {
            $purchase->forceFill(['payment_status' => $status])->save();
        }
    }

    /**
     * Ringkasan hutang per supplier.
     * - total_outstanding: seluruh sisa hutang
     * - due_outstanding: jatuh tempo dalam $dueWithinDays hari ke depan (termasuk hari ini)
     * - overdue_outstanding: jatuh tempo sudah lewat
     * Dihitung di PHP dengan sen (int) agar tidak terkena galat float SUM() di SQLite.
     *
     * @return array{suppliers: list<array<string, mixed>>, totals: array<string, mixed>}
     */
    public function summaryBySupplier(int $dueWithinDays = 7): array
    {
        $today = today();
        $soon = today()->addDays($dueWithinDays);
        $rows = [];

        foreach ($this->purchases->openPayablesQuery()->cursor() as $purchase) {
            $outstanding = $purchase->payableCents()['outstanding'];
            if ($outstanding <= 0) {
                continue;
            }

            $id = $purchase->supplier_id;
            $rows[$id] ??= [
                'supplier_id' => $id,
                'supplier_code' => $purchase->supplier?->code,
                'supplier_name' => $purchase->supplier?->name,
                'open_purchases' => 0,
                'total' => 0, 'due' => 0, 'overdue' => 0,
            ];

            $rows[$id]['open_purchases']++;
            $rows[$id]['total'] += $outstanding;
            if ($purchase->due_date) {
                if ($purchase->due_date->lt($today)) {
                    $rows[$id]['overdue'] += $outstanding;
                } elseif ($purchase->due_date->lte($soon)) {
                    $rows[$id]['due'] += $outstanding;
                }
            }
        }

        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        $totals = ['open_purchases' => 0, 'total' => 0, 'due' => 0, 'overdue' => 0];
        $suppliers = [];
        foreach ($rows as $r) {
            foreach (['open_purchases', 'total', 'due', 'overdue'] as $k) {
                $totals[$k] += $r[$k];
            }
            $suppliers[] = [
                'supplier_id' => $r['supplier_id'],
                'supplier_code' => $r['supplier_code'],
                'supplier_name' => $r['supplier_name'],
                'open_purchases' => $r['open_purchases'],
                'total_outstanding' => Money::fromCents($r['total']),
                'due_outstanding' => Money::fromCents($r['due']),
                'overdue_outstanding' => Money::fromCents($r['overdue']),
            ];
        }

        return [
            'suppliers' => $suppliers,
            'totals' => [
                'open_purchases' => $totals['open_purchases'],
                'total_outstanding' => Money::fromCents($totals['total']),
                'due_outstanding' => Money::fromCents($totals['due']),
                'overdue_outstanding' => Money::fromCents($totals['overdue']),
                'due_within_days' => $dueWithinDays,
            ],
        ];
    }

    /**
     * Pembelian belum lunas. status: unpaid, partial, atau overdue (lewat jatuh tempo).
     */
    public function listOpen(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->purchases->openPayablesQuery()
            ->when($filters['supplier_id'] ?? null, fn ($q, $id) => $q->where('supplier_id', $id))
            ->when($filters['status'] ?? null, function ($q, $status) {
                return match ($status) {
                    'overdue' => $q->whereNotNull('due_date')->whereDate('due_date', '<', today()),
                    default => $q->where('payment_status', $status),
                };
            })
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($w) use ($search) {
                    $w->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate($perPage);
    }

    /** Riwayat pembayaran satu pembelian beserta angka hutangnya. */
    public function history(int $purchaseId): ?array
    {
        $purchase = $this->purchases->withDetails($this->purchases->getQuery())->find($purchaseId);
        if (! $purchase) {
            return null;
        }

        return [
            'purchase' => $purchase,
            'payments' => $this->payments->forPurchase($purchaseId),
        ];
    }
}
