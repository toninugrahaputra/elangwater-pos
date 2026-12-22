<?php

namespace App\Services;

use App\Models\Sale;
use App\Support\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Statistik penjualan untuk Laporan Analitis. Transaksi yang dibatalkan tidak dihitung.
 * Omzet per barang sudah dikurangi diskon transaksi secara proporsional, sehingga jumlahnya
 * sama dengan omzet per periode (selisih paling banyak pembulatan sen).
 */
class SaleReportService
{
    public const TYPES = ['daily', 'monthly', 'yearly', 'sku', 'category', 'brand', 'customer', 'top', 'slow'];

    private const LIMIT = 20;

    public function report(string $type, string $from, string $to): array
    {
        $rows = match ($type) {
            'daily', 'monthly', 'yearly' => $this->byPeriod($type, $from, $to),
            'sku' => $this->byProduct($from, $to)->orderByDesc('revenue')->orderBy('label')->get(),
            'top' => $this->byProduct($from, $to)->orderByDesc('qty')->orderByDesc('revenue')->limit(self::LIMIT)->get(),
            'slow' => $this->slowest($from, $to),
            'customer' => $this->byCustomer($from, $to),
            'category' => $this->byGroup('categories', 'category_id', 'Tanpa kategori', $from, $to),
            'brand' => $this->byGroup('brands', 'brand_id', 'Tanpa brand', $from, $to),
        };

        return [
            'type' => $type,
            'date_from' => $from,
            'date_to' => $to,
            'rows' => $rows->map(fn ($r) => $this->row((array) $r))->values()->all(),
        ];
    }

    private function row(array $r): array
    {
        $revenue = Money::toCents((float) $r['revenue']);
        $cost = Money::toCents((float) $r['cost']);

        return [
            'label' => (string) $r['label'],
            'sku' => $r['sku'] ?? null,
            'count' => isset($r['count']) ? (int) $r['count'] : null,
            'qty' => (int) $r['qty'],
            'discount' => isset($r['discount']) ? Money::fromCents(Money::toCents((float) $r['discount'])) : null,
            'revenue' => Money::fromCents($revenue),
            'cost' => Money::fromCents($cost),
            'profit' => Money::fromCents($revenue - $cost),
        ];
    }

    private function byPeriod(string $type, string $from, string $to): Collection
    {
        $length = ['daily' => 10, 'monthly' => 7, 'yearly' => 4][$type];

        // Dihitung dari tabel terpisah: join langsung akan menggandakan total transaksi multi-barang.
        $sales = $this->completed(DB::table('sales as s'), $from, $to)
            ->selectRaw("substr(s.sale_date, 1, {$length}) as label, count(*) as count, sum(s.discount) as discount, sum(s.total) as revenue")
            ->groupBy('label')->get()->keyBy('label');
        $items = $this->completed($this->items(), $from, $to)
            ->selectRaw("substr(s.sale_date, 1, {$length}) as label, sum(i.qty) as qty, sum(i.qty * i.cost_price) as cost")
            ->groupBy('label')->get()->keyBy('label');

        return $this->periods($type, $from, $to, $sales->keys())->map(fn ($label) => [
            'label' => $label,
            'count' => $sales[$label]->count ?? 0,
            'discount' => $sales[$label]->discount ?? 0,
            'revenue' => $sales[$label]->revenue ?? 0,
            'qty' => $items[$label]->qty ?? 0,
            'cost' => $items[$label]->cost ?? 0,
        ]);
    }

    /** Periode tanpa penjualan ikut tampil sebagai 0 supaya grafik tidak menyesatkan. */
    private function periods(string $type, string $from, string $to, Collection $filled): Collection
    {
        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        if ($type === 'yearly' || $start->diffInDays($end) > ($type === 'daily' ? 366 : 3700)) {
            return $filled->sort()->values();
        }

        $labels = [];
        $cursor = $type === 'daily' ? $start : $start->startOfMonth();
        while ($cursor <= $end) {
            $labels[] = $cursor->format($type === 'daily' ? 'Y-m-d' : 'Y-m');
            $type === 'daily' ? $cursor->addDay() : $cursor->addMonth();
        }

        return collect($labels);
    }

    private function byProduct(string $from, string $to): Builder
    {
        return $this->completed($this->items(), $from, $to)
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->selectRaw('p.name as label, p.sku as sku, sum(i.qty) as qty, '.$this->revenueSql().' as revenue, sum(i.qty * i.cost_price) as cost')
            ->groupBy('p.id', 'p.name', 'p.sku');
    }

    private function byGroup(string $table, string $column, string $empty, string $from, string $to): Collection
    {
        return $this->completed($this->items(), $from, $to)
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin("{$table} as g", 'g.id', '=', "p.{$column}")
            ->selectRaw('coalesce(g.name, ?) as label, sum(i.qty) as qty, '.$this->revenueSql().' as revenue, sum(i.qty * i.cost_price) as cost', [$empty])
            ->groupBy('g.id', 'g.name')
            ->orderByDesc('revenue')->get();
    }

    private function byCustomer(string $from, string $to): Collection
    {
        // Dipisah seperti byPeriod() supaya total transaksi multi-barang tidak berlipat.
        $items = $this->completed($this->items(), $from, $to)
            ->selectRaw('coalesce(s.customer_id, 0) as id, sum(i.qty) as qty, sum(i.qty * i.cost_price) as cost')
            ->groupBy('id')->get()->keyBy('id');

        return $this->completed(DB::table('sales as s'), $from, $to)
            ->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->selectRaw("coalesce(s.customer_id, 0) as id, coalesce(max(c.name), 'Pelanggan Umum') as label, count(*) as count, sum(s.discount) as discount, sum(s.total) as revenue")
            ->groupBy('id')->orderByDesc('revenue')->get()
            ->map(fn ($r) => (array) $r + ['qty' => $items[$r->id]->qty ?? 0, 'cost' => $items[$r->id]->cost ?? 0]);
    }

    /** Produk aktif dengan penjualan paling sedikit, termasuk yang tidak terjual sama sekali. */
    private function slowest(string $from, string $to): Collection
    {
        return DB::table('products as p')
            ->leftJoinSub($this->byProduct($from, $to)->addSelect('p.id as id'), 'x', 'x.id', '=', 'p.id')
            ->where('p.status', 'active')
            ->selectRaw('p.name as label, p.sku as sku, coalesce(x.qty, 0) as qty, coalesce(x.revenue, 0) as revenue, coalesce(x.cost, 0) as cost')
            ->orderBy('qty')->orderBy('p.name')->limit(self::LIMIT)->get();
    }

    private function items(): Builder
    {
        return DB::table('sale_items as i')->join('sales as s', 's.id', '=', 'i.sale_id');
    }

    private function completed(Builder $query, string $from, string $to): Builder
    {
        return $query->where('s.status', Sale::STATUS_COMPLETED)->whereBetween('s.sale_date', [$from, $to]);
    }

    private function revenueSql(): string
    {
        return 'sum(case when s.subtotal > 0 then i.total * s.total / s.subtotal else 0 end)';
    }
}
