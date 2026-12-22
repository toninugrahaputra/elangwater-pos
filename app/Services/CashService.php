<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CashTransaction;
use App\Models\Sale;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Buku kas: gabungan penjualan selesai, pembayaran supplier, dan catatan manual.
 * Akun hanya dua: cash (uang di laci) dan bank (QRIS, transfer, giro).
 */
class CashService
{
    public const IN = ['saldo_awal' => 'Saldo Awal', 'modal' => 'Modal', 'pendapatan_lain' => 'Pendapatan Lain'];

    public const OUT = [
        'bbm' => 'BBM', 'gaji' => 'Gaji', 'listrik' => 'Listrik', 'internet' => 'Internet',
        'operasional' => 'Operasional', 'lainnya' => 'Pengeluaran Lain', 'prive' => 'Pengambilan Pemilik',
    ];

    public const AUTO = ['penjualan' => 'Penjualan', 'supplier' => 'Pembayaran Supplier', 'pindah_saldo' => 'Pindah Saldo'];

    public const REPORTS = ['cashflow', 'expense', 'profit'];

    /** @return array<string, string> */
    public static function categories(): array
    {
        return self::AUTO + self::IN + self::OUT;
    }

    public function list(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->ledger()
            ->whereBetween('date', [$filters['date_from'], $filters['date_to']])
            ->when($filters['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
            ->when($filters['account'] ?? null, fn ($q, $v) => $q->where('account', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->orderByDesc('date')->orderByDesc('created_at')->orderBy('number')->orderBy('type')
            ->paginate($perPage);
    }

    /** Saldo per akun: awal (sebelum rentang), masuk, keluar, dan akhir. */
    public function balances(string $from, string $to): array
    {
        $rows = $this->ledger()->where('cancelled', 0)->where('date', '<=', $to)
            ->selectRaw('account, type, case when date < ? then 1 else 0 end as earlier, sum(amount) as total', [$from])
            ->groupBy('account', 'type', 'earlier')->get();

        $result = [];
        foreach (['cash', 'bank'] as $account) {
            $sum = fn (string $type, int $earlier) => Money::toCents((string) ($rows->first(fn ($r) => $r->account === $account && $r->type === $type && (int) $r->earlier === $earlier)->total ?? 0));
            $opening = $sum('in', 1) - $sum('out', 1);
            $result[$account] = array_map(Money::fromCents(...), [
                'opening' => $opening, 'in' => $sum('in', 0), 'out' => $sum('out', 0),
                'closing' => $opening + $sum('in', 0) - $sum('out', 0),
            ]);
        }

        return $result;
    }

    public function create(array $data, int $userId): CashTransaction
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return CashTransaction::create([
                    'cash_number' => $this->nextNumber(),
                    'type' => $data['type'],
                    'account' => $data['account'],
                    'category' => $data['type'] === 'transfer' ? 'pindah_saldo' : $data['category'],
                    'transaction_date' => $data['transaction_date'],
                    'amount' => Money::fromCents(Money::toCents((string) $data['amount'])),
                    'description' => $data['description'] ?? null,
                    'created_by' => $userId,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    public function cancel(int $id, string $reason, int $userId): ?CashTransaction
    {
        return DB::transaction(function () use ($id, $reason, $userId) {
            $row = CashTransaction::query()->lockForUpdate()->find($id);
            if ($row?->cancelled_at) {
                throw new BusinessRuleException("{$row->cash_number} sudah dibatalkan sebelumnya.");
            }
            $row?->update(['cancelled_by' => $userId, 'cancelled_at' => now(), 'cancel_reason' => $reason]);

            return $row;
        });
    }

    public function report(string $type, string $from, string $to): array
    {
        return match ($type) {
            'cashflow' => $this->cashflow($from, $to),
            'expense' => $this->expense($from, $to),
            'profit' => $this->profit($from, $to),
        };
    }

    /** Pindah saldo tidak menambah atau mengurangi uang toko, jadi tidak ikut. */
    private function cashflow(string $from, string $to): array
    {
        return $this->active($from, $to)->where('category', '!=', 'pindah_saldo')
            ->selectRaw("date as label, sum(case when type = 'in' then amount else 0 end) as money_in, sum(case when type = 'out' then amount else 0 end) as money_out")
            ->groupBy('date')->orderBy('date')->get()
            ->map(fn ($r) => ['label' => $r->label, 'in' => $r->money_in, 'out' => $r->money_out, 'net' => Money::fromCents(Money::toCents((string) $r->money_in) - Money::toCents((string) $r->money_out))])
            ->all();
    }

    private function expense(string $from, string $to): array
    {
        return $this->active($from, $to)->where('type', 'out')->where('category', '!=', 'pindah_saldo')
            ->selectRaw('category, count(*) as count, sum(amount) as total')
            ->groupBy('category')->orderByDesc('total')->get()
            ->map(fn ($r) => ['label' => self::categories()[$r->category] ?? $r->category, 'count' => (int) $r->count, 'total' => $r->total])
            ->all();
    }

    /**
     * Laba bersih = laba kotor + pendapatan lain - biaya operasional. Pembayaran supplier tidak
     * dikurangkan karena harga beli sudah dihitung saat barang terjual; modal, saldo awal, dan
     * pengambilan pemilik bukan pendapatan atau biaya.
     */
    private function profit(string $from, string $to): array
    {
        $sales = fn (Builder $q) => $q->where('s.status', Sale::STATUS_COMPLETED)->whereBetween('s.sale_date', [$from, $to]);
        $revenue = Money::toCents((string) ($sales(DB::table('sales as s'))->sum('s.total') ?: 0));
        $cost = Money::toCents((string) ($sales(DB::table('sale_items as i')->join('sales as s', 's.id', '=', 'i.sale_id'))->sum(DB::raw('i.qty * i.cost_price')) ?: 0));
        $manual = $this->active($from, $to)->selectRaw('category, sum(amount) as total')->groupBy('category')->pluck('total', 'category')
            ->map(fn ($v) => Money::toCents((string) $v));

        $lines = [['Omzet', $revenue, false], ['Harga beli barang terjual', -$cost, false], ['Laba kotor', $revenue - $cost, true]];
        $net = $revenue - $cost;
        if ($other = $manual['pendapatan_lain'] ?? 0) {
            $lines[] = ['Pendapatan Lain', $other, false];
            $net += $other;
        }
        foreach (self::OUT as $key => $label) {
            if ($key !== 'prive' && ($amount = $manual[$key] ?? 0)) {
                $lines[] = [$label, -$amount, false];
                $net -= $amount;
            }
        }
        $lines[] = ['Laba bersih', $net, true];

        return array_map(fn ($l) => ['label' => $l[0], 'total' => Money::fromCents($l[1]), 'strong' => $l[2]], $lines);
    }

    private function active(string $from, string $to): Builder
    {
        return $this->ledger()->where('cancelled', 0)->whereBetween('date', [$from, $to]);
    }

    private function ledger(): Builder
    {
        $sales = DB::table('sales as s')->join('users as u', 'u.id', '=', 's.created_by')
            ->where('s.status', Sale::STATUS_COMPLETED)->where('s.total', '>', 0)
            ->selectRaw("null as manual_id, s.invoice_number as number, s.sale_date as date, s.created_at as created_at, 'in' as type,
                case when s.payment_method = 'cash' then 'cash' else 'bank' end as account, 'penjualan' as category,
                null as description, s.total as amount, u.name as user_name, 0 as cancelled, null as cancel_reason");

        $payments = DB::table('supplier_payments as p')->join('users as u', 'u.id', '=', 'p.created_by')
            ->join('purchases as b', 'b.id', '=', 'p.purchase_id')->leftJoin('suppliers as v', 'v.id', '=', 'b.supplier_id')
            ->selectRaw("null, b.invoice_number, date(p.paid_at), p.created_at, 'out',
                case when lower(trim(p.method)) in ('tunai', 'cash', 'kas') then 'cash' else 'bank' end, 'supplier',
                v.name, p.amount, u.name, 0, null");

        $manual = fn (string $type, string $account) => DB::table('cash_transactions as c')->join('users as u', 'u.id', '=', 'c.created_by')
            ->selectRaw("c.id, c.cash_number, c.transaction_date, c.created_at, {$type}, {$account}, c.category,
                c.description, c.amount, u.name, case when c.cancelled_at is null then 0 else 1 end, c.cancel_reason");

        return DB::query()->fromSub(
            $sales->unionAll($payments)
                ->unionAll($manual("case when c.type = 'in' then 'in' else 'out' end", 'c.account'))
                ->unionAll($manual("'in'", "case when c.account = 'cash' then 'bank' else 'cash' end")->where('c.type', 'transfer')),
            'ledger',
        );
    }

    private function nextNumber(): string
    {
        $prefix = 'KAS-'.Carbon::now(config('pos.timezone'))->format('Ymd').'-';
        $last = CashTransaction::where('cash_number', 'like', $prefix.'%')->orderByDesc('cash_number')->value('cash_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
