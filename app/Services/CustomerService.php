<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Sale;
use App\Repositories\CustomerRepositoryInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CustomerService
{
    public const REPORTS = ['top', 'active', 'inactive'];

    /** Pelanggan disebut aktif bila membeli dalam sekian hari terakhir. */
    public const ACTIVE_DAYS = 30;

    private const HISTORY_LIMIT = 20;

    public function __construct(protected CustomerRepositoryInterface $customerRepository)
    {
    }

    public function find($id)
    {
        return $this->customerRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->customerRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->customerRepository->update($id, $data);
    }

    public function delete($id)
    {
        $customer = $this->find($id);
        if ($customer?->sales()->exists()) {
            throw new BusinessRuleException("{$customer->name} punya riwayat belanja, jadi tidak bisa dihapus. Ubah statusnya menjadi nonaktif.");
        }

        return $this->customerRepository->delete($id);
    }

    public function getQuery()
    {
        return $this->customerRepository->getQuery();
    }

    /** Transaksi terakhir dan totalnya. Transaksi batal tetap terlihat, tapi tidak dihitung. */
    public function history($id): ?array
    {
        $customer = $this->find($id);
        if (! $customer) {
            return null;
        }
        $completed = $customer->sales()->where('status', Sale::STATUS_COMPLETED);

        return [
            'count' => (clone $completed)->count(),
            'total' => (string) ((clone $completed)->sum('total') ?: '0.00'),
            'sales' => $customer->sales()->with('items:id,sale_id,product_name,qty')->orderByDesc('id')->limit(self::HISTORY_LIMIT)->get()
                ->map(fn (Sale $s) => [
                    'invoice_number' => $s->invoice_number,
                    'date' => $s->sale_date,
                    'total' => $s->total,
                    'status' => $s->status,
                    'items' => $s->items->map(fn ($i) => "{$i->product_name} ({$i->qty})")->implode(', '),
                ])->all(),
        ];
    }

    public function report(string $type): Collection
    {
        $since = Carbon::parse(SaleService::today())->subDays(self::ACTIVE_DAYS)->toDateString();
        $query = $this->getQuery()->toBase()
            ->leftJoin('sales as s', fn ($join) => $join->on('s.customer_id', '=', 'customers.id')->where('s.status', Sale::STATUS_COMPLETED))
            ->selectRaw('customers.name, customers.phone, count(s.id) as count, coalesce(sum(s.total), 0) as total, max(s.sale_date) as last_date')
            ->groupBy('customers.id', 'customers.name', 'customers.phone');

        return match ($type) {
            'top' => $query->having('count', '>', 0)->orderByDesc('total')->orderBy('customers.name')->limit(20)->get(),
            'active' => $query->having('last_date', '>=', $since)->orderByDesc('last_date')->orderBy('customers.name')->limit(100)->get(),
            // Nonaktif sengaja tidak ikut: daftar ini untuk dihubungi lagi.
            'inactive' => $query->where('customers.is_active', true)->havingRaw('last_date is null or last_date < ?', [$since])
                ->orderBy('last_date')->orderBy('customers.name')->limit(100)->get(),
        };
    }
}
