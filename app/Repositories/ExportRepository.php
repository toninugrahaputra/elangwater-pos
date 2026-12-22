<?php

namespace App\Repositories;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class ExportRepository implements ExportRepositoryInterface
{
    public function products(array $filters): LazyCollection
    {
        return DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->leftJoin('brands as b', 'b.id', '=', 'p.brand_id')
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('p.category_id', $v))
            ->select([
                'p.sku', 'p.barcode', 'p.name', 'c.name as category', 'b.name as brand', 'p.unit', 'p.volume',
                'p.purchase_price', 'p.retail_price', 'p.wholesale_price', 'p.agency_price', 'p.minimum_stock', 'p.status',
                DB::raw('(select coalesce(sum(quantity), 0) from product_stocks where product_stocks.product_id = p.id) as total_stock'),
            ])
            ->orderBy('p.name')->orderBy('p.id')
            ->cursor();
    }

    public function stocks(array $filters): LazyCollection
    {
        return DB::table('product_stocks as ps')
            ->join('products as p', 'p.id', '=', 'ps.product_id')
            ->join('warehouses as w', 'w.id', '=', 'ps.warehouse_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->when($filters['warehouse_id'] ?? null, fn ($q, $v) => $q->where('ps.warehouse_id', $v))
            ->when($filters['category_id'] ?? null, fn ($q, $v) => $q->where('p.category_id', $v))
            ->select([
                'w.code as warehouse_code', 'w.name as warehouse', 'p.sku', 'p.name', 'c.name as category',
                'p.unit', 'ps.quantity', 'p.minimum_stock',
            ])
            ->orderBy('w.name')->orderBy('p.name')->orderBy('ps.id')
            ->cursor();
    }

    public function purchases(array $filters): LazyCollection
    {
        return $this->purchaseBase($filters)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('pu.status', $v))
            ->orderBy('pu.purchase_date')->orderBy('pu.id')
            ->cursor();
    }

    public function payables(array $filters): LazyCollection
    {
        return $this->purchaseBase($filters)
            ->where('pu.status', 'completed')
            ->whereIn('pu.payment_status', ['unpaid', 'partial'])
            ->when($filters['status'] ?? null, function ($q, $v) {
                return $v === 'overdue'
                    ? $q->whereNotNull('pu.due_date')->whereDate('pu.due_date', '<', today())
                    : $q->where('pu.payment_status', $v);
            })
            ->orderByRaw('pu.due_date is null')->orderBy('pu.due_date')->orderBy('pu.id')
            ->cursor();
    }

    public function purchaseReturns(array $filters): LazyCollection
    {
        return DB::table('purchase_return_items as i')
            ->join('purchase_returns as r', 'r.id', '=', 'i.purchase_return_id')
            ->join('purchases as pu', 'pu.id', '=', 'r.purchase_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'pu.supplier_id')
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin('users as u', 'u.id', '=', 'r.created_by')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('r.return_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('r.return_date', '<=', $v))
            ->when($filters['supplier_id'] ?? null, fn ($q, $v) => $q->where('pu.supplier_id', $v))
            ->when($filters['warehouse_id'] ?? null, fn ($q, $v) => $q->where('pu.warehouse_id', $v))
            ->select([
                'r.return_number', 'r.return_date', 'pu.invoice_number', 's.name as supplier',
                'p.sku', 'p.name as product', 'i.qty', 'i.amount', 'r.notes', 'u.name as created_by',
            ])
            ->orderBy('r.return_date')->orderBy('r.id')->orderBy('i.id')
            ->cursor();
    }

    public function sales(array $filters): LazyCollection
    {
        return DB::table('sale_items as i')
            ->join('sales as s', 's.id', '=', 'i.sale_id')
            ->leftJoin('users as u', 'u.id', '=', 's.created_by')
            ->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->where('s.sale_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->where('s.sale_date', '<=', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('s.status', $v))
            ->select([
                's.invoice_number', 's.sale_date', 'u.name as cashier', 'c.name as customer', 's.payment_method', 's.status', 's.discount_percent', 's.cancel_reason',
                'i.sku', 'i.product_name', 'i.unit', 'i.qty', 'i.unit_price', 'i.total',
            ])
            ->orderBy('s.id')->orderBy('i.id')
            ->cursor();
    }

    /** Dasar untuk pembelian dan hutang: pembelian + supplier + gudang + total dibayar dan diretur. */
    private function purchaseBase(array $filters): Builder
    {
        return DB::table('purchases as pu')
            ->leftJoin('suppliers as s', 's.id', '=', 'pu.supplier_id')
            ->leftJoin('warehouses as w', 'w.id', '=', 'pu.warehouse_id')
            ->when($filters['date_from'] ?? null, fn ($q, $v) => $q->whereDate('pu.purchase_date', '>=', $v))
            ->when($filters['date_to'] ?? null, fn ($q, $v) => $q->whereDate('pu.purchase_date', '<=', $v))
            ->when($filters['supplier_id'] ?? null, fn ($q, $v) => $q->where('pu.supplier_id', $v))
            ->when($filters['warehouse_id'] ?? null, fn ($q, $v) => $q->where('pu.warehouse_id', $v))
            ->select([
                'pu.invoice_number', 'pu.purchase_date', 'pu.due_date', 's.code as supplier_code', 's.name as supplier',
                'w.name as warehouse', 'pu.subtotal', 'pu.discount', 'pu.tax', 'pu.total', 'pu.status', 'pu.payment_status',
                DB::raw('(select coalesce(sum(amount), 0) from supplier_payments where supplier_payments.purchase_id = pu.id) as paid_total'),
                DB::raw('(select coalesce(sum(ri.amount), 0) from purchase_return_items ri join purchase_returns rr on rr.id = ri.purchase_return_id where rr.purchase_id = pu.id) as returned_total'),
            ]);
    }
}
