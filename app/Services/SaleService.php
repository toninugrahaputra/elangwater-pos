<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Repositories\SaleRepositoryInterface;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penjualan kasir. Harga, diskon, dan total dihitung di sini dari database; browser hanya
 * mengirim produk dan jumlah. Penjualan dan pemotongan stok berada dalam satu transaksi
 * database, jadi stok kurang pada satu barang membatalkan semuanya.
 */
class SaleService
{
    public function __construct(
        protected SaleRepositoryInterface $sales,
        protected StockService $stock,
        protected DeliveryService $deliveries,
        protected WholesaleService $wholesale,
    ) {
    }

    /**
     * @param  array{client_ref:string, items:list<array{product_id:int, qty:int}>, discount_percent?:mixed, payment_method:string, cash_received?:mixed, expected_total:mixed, customer_id?:?int, delivery?:?array}  $data
     */
    public function checkout(array $data, int $userId): Sale
    {
        // Dua kasir bersamaan bisa mendapat nomor struk yang sama; yang kalah mengulang dengan nomor berikutnya.
        for ($attempt = 1; ; $attempt++) {
            if ($existing = $this->sales->findByClientRef($data['client_ref'])) {
                if ($existing->created_by !== $userId) {
                    throw new BusinessRuleException('Transaksi ini sudah diproses oleh kasir lain.');
                }

                return $existing;
            }

            try {
                return DB::transaction(fn () => $this->store($data, $userId), 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    private function store(array $data, int $userId): Sale
    {
        $warehouse = $this->warehouse();
        $products = Product::query()->whereIn('id', array_column($data['items'], 'product_id'))->get()->keyBy('id');

        foreach ($data['items'] as $index => $item) {
            $product = $products->get($item['product_id']);
            if (! $product || $product->status !== 'active') {
                throw ValidationException::withMessages(["items.{$index}.product_id" => ($product?->name ?? 'Produk').' sudah tidak dijual. Hapus dari keranjang.']);
            }
        }

        // Grosir bergantung pada jumlah seluruh keranjang, jadi harga ditentukan sekaligus.
        $prices = $this->wholesale->price(array_map(function ($item) use ($products) {
            $product = $products->get($item['product_id']);

            return ['unit' => $product->unit, 'qty' => (int) $item['qty'], 'retail' => $product->retail_price, 'wholesale' => $product->wholesale_price];
        }, array_values($data['items'])));

        $subtotal = 0;
        $lines = [];
        foreach (array_values($data['items']) as $index => $item) {
            $product = $products->get($item['product_id']);
            $price = $prices[$index]['cents'];
            $lineTotal = $price * (int) $item['qty'];
            $subtotal += $lineTotal;
            $lines[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit,
                'qty' => (int) $item['qty'],
                'unit_price' => Money::fromCents($price),
                'cost_price' => Money::fromCents(Money::toCents($product->purchase_price)),
                'total' => Money::fromCents($lineTotal),
                'promo_name' => $prices[$index]['wholesale'] ? WholesaleService::LABEL : null,
            ];
        }

        // Persen dalam perseratus (12,5% = 1250). Diskon dibulatkan ke rupiah penuh.
        $percent = Money::toCents((string) ($data['discount_percent'] ?? 0));
        $discount = Money::mulDiv($subtotal, $percent, 1000000) * 100;
        $total = $subtotal - $discount;

        if ($total !== Money::toCents((string) $data['expected_total'])) {
            throw new BusinessRuleException('Harga berubah menjadi '.Money::rupiah($total).'. Muat ulang halaman kasir, lalu periksa keranjang.');
        }

        $paid = $data['payment_method'] === 'cash' ? Money::toCents((string) $data['cash_received']) : $total;
        if ($paid < $total) {
            throw ValidationException::withMessages(['cash_received' => 'Uang diterima kurang '.Money::rupiah($total - $paid).'.']);
        }

        $now = Carbon::now(config('pos.timezone'));
        $number = $this->nextNumber($now);
        $sale = $this->sales->create([
            'invoice_number' => $number,
            'client_ref' => $data['client_ref'],
            'warehouse_id' => $warehouse->id,
            'customer_id' => $data['customer_id'] ?? null,
            'sale_date' => $now->toDateString(),
            'subtotal' => Money::fromCents($subtotal),
            'discount_percent' => Money::fromCents($percent),
            'discount' => Money::fromCents($discount),
            'total' => Money::fromCents($total),
            'payment_method' => $data['payment_method'],
            'paid_amount' => Money::fromCents($paid),
            'change_amount' => Money::fromCents($paid - $total),
            'status' => Sale::STATUS_COMPLETED,
            'created_by' => $userId,
        ]);
        $sale->items()->createMany($lines);

        // Urutan kunci stok selalu sama supaya dua transaksi tidak saling menunggu.
        foreach (collect($lines)->sortBy('product_id') as $line) {
            $this->stock->decrease($line['product_id'], $warehouse->id, $line['qty'], 'sale', $sale->id, $number, 'Penjualan kasir');
        }

        if (! empty($data['delivery'])) {
            $this->deliveries->createFor($sale, $data['delivery'], $userId);
        }

        return $this->sales->find($sale->id);
    }

    /** Batal: stok kembali ke gudang asal, catatan penjualan tetap ada. */
    public function cancel(int $id, string $reason, int $userId): ?Sale
    {
        return DB::transaction(function () use ($id, $reason, $userId) {
            $sale = $this->sales->findForUpdate($id);
            if (! $sale) {
                return null;
            }
            if ($sale->status === Sale::STATUS_CANCELLED) {
                throw new BusinessRuleException("Transaksi {$sale->invoice_number} sudah dibatalkan sebelumnya.");
            }
            $this->deliveries->cancelForSale($sale->id, $userId);

            $sale->update([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            foreach ($sale->items->sortBy('product_id') as $item) {
                $this->stock->increase($item->product_id, $sale->warehouse_id, $item->qty, 'sale_cancel', $sale->id, $sale->invoice_number, "Pembatalan: {$reason}");
            }

            return $this->sales->find($sale->id);
        }, 3);
    }

    /** Rekap untuk mencocokkan uang: hanya transaksi selesai yang dihitung sebagai penjualan. */
    public function summary(string $from, string $to): array
    {
        $methods = array_fill_keys(Sale::PAYMENT_METHODS, ['count' => 0, 'total' => 0]);
        $count = $total = $discount = $cancelledCount = $cancelledTotal = 0;

        foreach ($this->sales->totalsBetween($from, $to) as $row) {
            $cents = Money::toCents($row['total']);
            if ($row['status'] === Sale::STATUS_CANCELLED) {
                $cancelledCount += (int) $row['count'];
                $cancelledTotal += $cents;

                continue;
            }
            $count += (int) $row['count'];
            $total += $cents;
            $discount += Money::toCents($row['discount']);
            $methods[$row['payment_method']] = ['count' => (int) $row['count'], 'total' => $cents];
        }

        return [
            'date_from' => $from,
            'date_to' => $to,
            'count' => $count,
            'total' => Money::fromCents($total),
            'discount' => Money::fromCents($discount),
            'methods' => array_map(fn ($m) => ['count' => $m['count'], 'total' => Money::fromCents($m['total'])], $methods),
            'cancelled' => ['count' => $cancelledCount, 'total' => Money::fromCents($cancelledTotal)],
        ];
    }

    public function query(): Builder
    {
        return $this->sales->query();
    }

    public function find(int $id): ?Sale
    {
        return $this->sales->find($id);
    }

    public static function today(): string
    {
        return Carbon::now(config('pos.timezone'))->toDateString();
    }

    private function warehouse(): Warehouse
    {
        $code = config('pos.warehouse_code');

        return Warehouse::query()->where('code', $code)->first()
            ?? throw new BusinessRuleException("Gudang kasir dengan kode {$code} belum ada. Tambahkan dulu di menu Gudang.");
    }

    private function nextNumber(Carbon $now): string
    {
        $prefix = 'INV-'.$now->format('Ymd').'-';
        $last = $this->sales->lastNumberWithPrefix($prefix);
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
