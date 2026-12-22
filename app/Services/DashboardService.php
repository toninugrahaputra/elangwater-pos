<?php

namespace App\Services;

use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockOpname;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Isi dashboard per role. Susunan kartu mengikuti role, tetapi tiap kartu tetap dijaga
 * permission: kartu yang datanya tidak boleh dilihat user tidak dihitung dan tidak dikirim.
 */
class DashboardService
{
    /** Kartu => permission yang dibutuhkan. */
    private const CARDS = [
        'sales_today' => 'sales.index',
        'sales_month' => 'sales.index',
        'profit_month' => 'sales.index',
        'cash_balance' => 'cash-transactions.index',
        'bank_balance' => 'cash-transactions.index',
        'payables' => 'payables.index',
        'deliveries' => 'sales.index',
        'purchases_pending' => 'purchases.index',
        'opname_review' => 'stock-mutations.approve',
        'opname_running' => 'stock-mutations.create',
        'low_stock' => 'product-stocks.index',
        'empty_stock' => 'product-stocks.index',
        'my_sales' => 'pos.access',
        'my_cash' => 'pos.access',
        'my_non_cash' => 'pos.access',
    ];

    /** Susunan kartu per role. Role lain mendapat semua kartu yang diizinkan. */
    private const LAYOUTS = [
        'superadmin' => ['sales_today', 'sales_month', 'profit_month', 'cash_balance', 'bank_balance', 'payables', 'opname_review', 'low_stock'],
        'admin-toko' => ['sales_today', 'cash_balance', 'bank_balance', 'payables', 'deliveries', 'purchases_pending', 'opname_review', 'low_stock'],
        'kasir' => ['my_sales', 'my_cash', 'my_non_cash', 'low_stock'],
        'gudang' => ['low_stock', 'empty_stock', 'purchases_pending', 'opname_running'],
    ];

    private const MY_SALES_LIMIT = 10;

    private User $user;

    private string $today;

    private Collection $lowStock;

    private ?Collection $mine = null;

    private ?array $balances = null;

    public function __construct(
        protected SaleService $sales,
        protected SaleReportService $reports,
        protected CashService $cash,
        protected PayableService $payables,
        protected DeliveryService $deliveries,
    ) {}

    public function for(User $user): array
    {
        $this->user = $user;
        $this->today = SaleService::today();
        $this->lowStock = $user->can('product-stocks.index') ? $this->lowStockRows() : collect();

        $role = collect(array_keys(self::LAYOUTS))->first(fn ($r) => $user->hasRole($r));
        $keys = array_filter(self::LAYOUTS[$role] ?? array_keys(self::CARDS), fn ($k) => $user->can(self::CARDS[$k]));

        return [
            'cards' => array_values(array_map(fn ($k) => ['key' => $k] + $this->card($k), $keys)),
            'low_stock' => $user->can('product-stocks.index') ? $this->lowStock->all() : null,
            'my_sales' => $role === 'kasir' && $user->can('pos.access') ? $this->myRecentSales() : null,
        ];
    }

    private function card(string $key): array
    {
        return match ($key) {
            'sales_today' => $this->salesToday(),
            'sales_month' => $this->month('Penjualan Bulan Ini', 'revenue', 'Setelah diskon', 'calendar-days', 'green'),
            'profit_month' => $this->month('Laba Kotor Bulan Ini', 'profit', 'Penjualan dikurangi harga beli', 'trending-up', 'green'),
            'cash_balance' => $this->balance('cash', 'Saldo Tunai', 'wallet'),
            'bank_balance' => $this->balance('bank', 'Saldo Bank', 'landmark'),
            'payables' => $this->payable(),
            'deliveries' => $this->delivery(),
            'purchases_pending' => $this->make('PO Belum Diterima', $n = Purchase::where('status', Purchase::STATUS_PENDING)->count(),
                $n ? 'Menunggu barang datang' : 'Tidak ada PO yang ditunggu', 'package', 'blue',
                $this->user->can('purchases.index') ? '/pembelian/po' : null),
            'opname_review' => $this->make('Opname Menunggu Persetujuan', $n = StockOpname::where('status', 'submitted')->count(),
                $n ? 'Perlu diperiksa' : 'Tidak ada yang perlu diperiksa', 'clipboard-check', $n ? 'orange' : 'blue', '/inventori/opname'),
            'opname_running' => $this->make('Opname Berjalan', $n = StockOpname::where('status', 'counting')->count(),
                $n ? 'Lanjutkan penghitungan' : 'Tidak ada opname berjalan', 'clipboard-list', $n ? 'orange' : 'blue', '/inventori/opname'),
            'low_stock' => $this->make('Stok Menipis', $n = $this->lowStock->count(),
                $n ? 'Sudah mencapai stok minimum' : 'Semua stok aman', 'alert-triangle', $n ? 'red' : 'green', '/inventori/stok'),
            'empty_stock' => $this->make('Stok Habis', $n = $this->lowStock->where('quantity', '<=', 0)->count(),
                $n ? 'Perlu segera diisi' : 'Tidak ada stok kosong', 'package-x', $n ? 'red' : 'green', '/inventori/stok'),
            'my_sales' => $this->mySales('Penjualan Saya Hari Ini', Sale::PAYMENT_METHODS, 'shopping-cart', 'green'),
            'my_cash' => $this->mySales('Tunai Saya Terima', ['cash'], 'wallet', 'blue'),
            'my_non_cash' => $this->mySales('QRIS & Transfer', ['qris', 'transfer'], 'qr-code', 'blue'),
        };
    }

    private function make(string $label, int|string $value, string $sub, string $icon, string $tone, ?string $href = null): array
    {
        return ['label' => $label, 'value' => (string) $value, 'sub' => $sub, 'icon' => $icon, 'tone' => $tone, 'href' => $href];
    }

    private function salesToday(): array
    {
        $s = $this->sales->summary($this->today, $this->today);

        return $this->make('Penjualan Hari Ini', Money::rupiah(Money::toCents($s['total'])), $s['count'].' transaksi', 'shopping-cart', 'green', $this->reportLink());
    }

    private function month(string $label, string $field, string $sub, string $icon, string $tone): array
    {
        $from = Carbon::parse($this->today)->startOfMonth()->toDateString();
        $cents = array_sum(array_map(fn ($r) => Money::toCents($r[$field]), $this->reports->report('monthly', $from, $this->today)['rows']));

        return $this->make($label, Money::rupiah($cents), $sub, $icon, $tone, $this->reportLink());
    }

    private function balance(string $account, string $label, string $icon): array
    {
        $this->balances ??= $this->cash->balances($this->today, $this->today);
        $b = $this->balances[$account];

        return $this->make($label, Money::rupiah(Money::toCents($b['closing'])),
            'Hari ini masuk '.Money::rupiah(Money::toCents($b['in'])).', keluar '.Money::rupiah(Money::toCents($b['out'])),
            $icon, 'blue', '/keuangan/kas');
    }

    private function payable(): array
    {
        $t = $this->payables->summaryBySupplier()['totals'];
        $overdue = Money::toCents($t['overdue_outstanding']);

        return $this->make('Hutang Supplier', Money::rupiah(Money::toCents($t['total_outstanding'])),
            $overdue > 0 ? 'Terlambat '.Money::rupiah($overdue) : 'Tidak ada yang terlambat',
            'credit-card', $overdue > 0 ? 'red' : 'orange', '/keuangan/hutang');
    }

    private function delivery(): array
    {
        $c = $this->deliveries->counts();

        return $this->make('Pengiriman Belum Selesai', $c['waiting'] + $c['shipping'] + $c['failed'],
            "{$c['waiting']} menunggu, {$c['shipping']} dikirim, {$c['failed']} gagal", 'truck', $c['failed'] ? 'orange' : 'blue', '/distribusi/do');
    }

    private function mySales(string $label, array $methods, string $icon, string $tone): array
    {
        $this->mine ??= Sale::query()->where('created_by', $this->user->id)->where('sale_date', $this->today)
            ->where('status', Sale::STATUS_COMPLETED)->get(['payment_method', 'total']);
        $rows = $this->mine->whereIn('payment_method', $methods);

        return $this->make($label, Money::rupiah($rows->sum(fn ($s) => Money::toCents($s->total))), $rows->count().' transaksi hari ini', $icon, $tone);
    }

    private function myRecentSales(): array
    {
        return Sale::query()->with('customer:id,name')->where('created_by', $this->user->id)->where('sale_date', $this->today)
            ->orderByDesc('id')->limit(self::MY_SALES_LIMIT)->get()
            ->map(fn (Sale $s) => [
                'invoice_number' => $s->invoice_number,
                'created_at' => $s->created_at,
                'customer' => $s->customer?->name ?? 'Pelanggan Umum',
                'payment_method' => $s->payment_method,
                'total' => $s->total,
                'status' => $s->status,
            ])->all();
    }

    /** Sama dengan laporan Peringatan Sisa Stok: stok yang sudah mencapai Stok Minimum produknya. */
    private function lowStockRows(): Collection
    {
        return ProductStock::query()->toBase()
            ->join('products as p', 'p.id', '=', 'product_stocks.product_id')
            ->join('warehouses as w', 'w.id', '=', 'product_stocks.warehouse_id')
            ->whereColumn('product_stocks.quantity', '<=', 'p.minimum_stock')
            ->orderBy('product_stocks.quantity')->orderBy('p.name')->orderBy('w.name')
            ->get(['p.name', 'p.sku', 'p.unit', 'p.minimum_stock', 'w.name as warehouse', 'product_stocks.quantity'])
            ->map(fn ($r) => [
                'name' => $r->name, 'sku' => $r->sku, 'unit' => $r->unit, 'warehouse' => $r->warehouse,
                'quantity' => (int) $r->quantity, 'minimum_stock' => (int) $r->minimum_stock,
            ]);
    }

    private function reportLink(): ?string
    {
        return $this->user->can('reports.analytics') ? '/laporan' : null;
    }
}
