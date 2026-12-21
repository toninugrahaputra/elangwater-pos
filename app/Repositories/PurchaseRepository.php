<?php

namespace App\Repositories;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PurchaseRepository implements PurchaseRepositoryInterface
{
    public function __construct(protected Purchase $model)
    {
    }

    public function all(): Collection
    {
        return $this->withDetails($this->model->newQuery())->get();
    }

    public function find($id)
    {
        return $this->withDetails($this->model->newQuery())->find($id);
    }

    /** Ambil dengan kunci tulis; hanya untuk dipakai di dalam transaksi. */
    public function findForUpdate($id)
    {
        return $this->model->newQuery()->lockForUpdate()->find($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $purchase = $this->model->find($id);
        if ($purchase) {
            $purchase->update($data);

            return $purchase;
        }

        return null;
    }

    public function delete($id)
    {
        return $this->model->destroy($id);
    }

    public function getQuery(): Builder
    {
        return $this->model->newQuery();
    }

    /** Muat relasi dan total bayar dan retur sekaligus (tanpa N+1). */
    public function withDetails(Builder $query): Builder
    {
        return $query
            ->with(['supplier', 'warehouse', 'items.product'])
            ->withSum('payments as paid_total', 'amount')
            ->withSum('returnItems as returned_total', 'amount');
    }

    /** Pembelian yang sudah diterima dan belum lunas (payment_status unpaid atau partial). */
    public function openPayablesQuery(): Builder
    {
        return $this->withDetails($this->model->newQuery())
            ->where('status', Purchase::STATUS_COMPLETED)
            ->whereIn('payment_status', [Purchase::PAYMENT_UNPAID, Purchase::PAYMENT_PARTIAL]);
    }

    public function lastInvoiceNumberWithPrefix(string $prefix): ?string
    {
        return $this->model->newQuery()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
    }
}
