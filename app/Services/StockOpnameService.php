<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Alur: counting --ajukan--> submitted --setujui--> approved
 *                            submitted --kembalikan--> counting
 *       counting / submitted --batalkan--> cancelled
 *
 * Stok baru berubah saat disetujui, dan yang diterapkan adalah selisihnya (fisik dikurangi stok
 * sistem pada saat dihitung). Jadi penjualan setelah barang dihitung tetap terhitung.
 */
class StockOpnameService
{
    public const LABELS = ['counting' => 'masih dihitung', 'submitted' => 'menunggu persetujuan', 'approved' => 'sudah disetujui', 'cancelled' => 'sudah dibatalkan'];

    private const RELATIONS = ['warehouse:id,name', 'creator:id,name', 'submitter:id,name', 'closer:id,name', 'items'];

    public function __construct(protected StockService $stock)
    {
    }

    public function query()
    {
        return StockOpname::query()->with(self::RELATIONS);
    }

    public function find(int $id): ?StockOpname
    {
        return $this->query()->find($id);
    }

    /** @param  array{warehouse_id:int, category_id?:?int, product_ids?:?list<int>}  $data */
    public function create(array $data, int $userId): StockOpname
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $this->store($data, $userId), 3);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }

    private function store(array $data, int $userId): StockOpname
    {
        // Mengunci gudang mencegah dua opname dibuat bersamaan untuk gudang yang sama.
        $warehouse = Warehouse::query()->lockForUpdate()->findOrFail($data['warehouse_id']);
        $open = StockOpname::where('warehouse_id', $warehouse->id)->whereIn('status', ['counting', 'submitted'])->value('opname_number');
        if ($open) {
            throw new BusinessRuleException("{$open} di {$warehouse->name} belum selesai. Selesaikan atau batalkan dulu.");
        }

        // Produk nonaktif ikut dihitung hanya bila catatan stoknya masih ada.
        $products = Product::query()
            ->where(fn ($q) => $q->where('status', 'active')->orWhereIn('id', ProductStock::where('warehouse_id', $warehouse->id)->where('quantity', '!=', 0)->select('product_id')))
            ->when($data['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($data['product_ids'] ?? null, fn ($q, $ids) => $q->whereIn('id', $ids))
            ->get(['id', 'name', 'sku', 'unit']);
        if ($products->isEmpty()) {
            throw new BusinessRuleException('Tidak ada barang untuk dihitung pada pilihan ini.');
        }

        $scope = match (true) {
            ! empty($data['product_ids']) => $products->count().' barang pilihan',
            ! empty($data['category_id']) => 'Kategori '.Category::whereKey($data['category_id'])->value('name'),
            default => 'Semua barang',
        };
        $opname = StockOpname::create([
            'opname_number' => $this->nextNumber(),
            'warehouse_id' => $warehouse->id,
            'status' => 'counting',
            'scope' => mb_substr($scope, 0, 120),
            'created_by' => $userId,
        ]);
        $opname->items()->createMany($products->map(fn ($p) => [
            'product_id' => $p->id, 'product_name' => $p->name, 'sku' => $p->sku, 'unit' => $p->unit,
        ])->all());

        return $this->find($opname->id);
    }

    /** Isi, ubah, atau kosongkan (null) jumlah fisik. Stok sistem selalu direkam ulang saat itu juga. */
    public function count(int $id, int $itemId, ?int $qty, int $userId): ?StockOpnameItem
    {
        return $this->changeItem($id, $itemId, function (StockOpname $opname, StockOpnameItem $item) use ($qty, $userId) {
            $system = $qty === null ? null : (int) ProductStock::where('warehouse_id', $opname->warehouse_id)->where('product_id', $item->product_id)->value('quantity');
            $item->fill([
                'physical_qty' => $qty,
                'system_qty' => $system,
                'cost_price' => $qty === null ? null : Product::whereKey($item->product_id)->value('purchase_price'),
                'counted_by' => $qty === null ? null : $userId,
                'counted_at' => $qty === null ? null : now(),
            ]);
            if ($qty === null || $qty === $system) {
                $item->fill(['reason' => null, 'note' => null]);
            }
            $item->save();
        });
    }

    public function explain(int $id, int $itemId, ?string $reason, ?string $note): ?StockOpnameItem
    {
        return $this->changeItem($id, $itemId, function (StockOpname $opname, StockOpnameItem $item) use ($reason, $note) {
            if (! $item->difference()) {
                throw new BusinessRuleException("{$item->product_name} tidak punya selisih, jadi tidak perlu alasan.");
            }
            $item->update(['reason' => $reason, 'note' => $note]);
        });
    }

    public function submit(int $id, int $userId): ?StockOpname
    {
        return $this->change($id, ['counting'], 'diajukan', function (StockOpname $opname) use ($userId) {
            $counted = $opname->items()->whereNotNull('physical_qty')->get();
            if ($counted->isEmpty()) {
                throw new BusinessRuleException('Belum ada barang yang dihitung.');
            }
            $missing = $counted->filter(fn ($i) => $i->difference() !== 0 && (! $i->reason || ($i->reason === 'lainnya' && ! $i->note)));
            if ($missing->isNotEmpty()) {
                throw new BusinessRuleException("{$missing->count()} barang selisih belum lengkap alasannya, misalnya {$missing->first()->product_name}.");
            }
            $opname->update(['status' => 'submitted', 'submitted_by' => $userId, 'submitted_at' => now(), 'review_note' => null]);
        });
    }

    public function sendBack(int $id, string $note): ?StockOpname
    {
        return $this->change($id, ['submitted'], 'dikembalikan', fn (StockOpname $o) => $o->update(['status' => 'counting', 'review_note' => $note]));
    }

    public function cancel(int $id, int $userId): ?StockOpname
    {
        return $this->change($id, ['counting', 'submitted'], 'dibatalkan', fn (StockOpname $o) => $o->update(['status' => 'cancelled', 'closed_by' => $userId, 'closed_at' => now()]));
    }

    public function approve(int $id, int $userId): ?StockOpname
    {
        return $this->change($id, ['submitted'], 'disetujui', function (StockOpname $opname) use ($userId) {
            $labels = ['rusak' => 'Rusak', 'hilang' => 'Hilang', 'salah_catat' => 'Salah catat', 'lainnya' => 'Lainnya'];
            // Urutan kunci stok sama dengan penjualan supaya tidak saling menunggu.
            foreach ($opname->items()->whereNotNull('physical_qty')->get()->sortBy('product_id') as $item) {
                $diff = $item->difference();
                if ($diff === 0) {
                    continue;
                }
                $note = 'Stock opname: '.$labels[$item->reason].($item->note ? ", {$item->note}" : '');
                $args = [$item->product_id, $opname->warehouse_id, abs($diff), 'stock_opname', $opname->id, $opname->opname_number, $note];
                $diff > 0 ? $this->stock->increase(...$args) : $this->stock->decrease(...$args);
            }
            $opname->update(['status' => 'approved', 'closed_by' => $userId, 'closed_at' => now()]);
        });
    }

    private function changeItem(int $id, int $itemId, callable $apply): ?StockOpnameItem
    {
        return DB::transaction(function () use ($id, $itemId, $apply) {
            $opname = $this->lock($id, ['counting'], 'diubah');
            $item = $opname?->items()->whereKey($itemId)->first();
            if (! $item) {
                return null;
            }
            $apply($opname, $item);

            return $item;
        }, 3);
    }

    private function change(int $id, array $from, string $action, callable $apply): ?StockOpname
    {
        return DB::transaction(function () use ($id, $from, $action, $apply) {
            $opname = $this->lock($id, $from, $action);
            if (! $opname) {
                return null;
            }
            $apply($opname);

            return $this->find($id);
        }, 3);
    }

    private function lock(int $id, array $from, string $action): ?StockOpname
    {
        $opname = StockOpname::query()->lockForUpdate()->find($id);
        if ($opname && ! in_array($opname->status, $from, true)) {
            throw new BusinessRuleException("{$opname->opname_number} ".self::LABELS[$opname->status].", jadi tidak bisa {$action}. Muat ulang halaman.");
        }

        return $opname;
    }

    private function nextNumber(): string
    {
        $prefix = 'SO-'.Carbon::now(config('pos.timezone'))->format('Ymd').'-';
        $last = StockOpname::where('opname_number', 'like', $prefix.'%')->orderByDesc('opname_number')->value('opname_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
