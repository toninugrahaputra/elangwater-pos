<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Purchase extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';      // "Draft" di PRD
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_UNPAID = 'unpaid';
    public const PAYMENT_PARTIAL = 'partial';
    public const PAYMENT_PAID = 'paid';

    /** payment_status sengaja tidak ada di sini: hanya diisi oleh service. */
    protected $fillable = [
        'invoice_number', 'supplier_id', 'warehouse_id', 'purchase_date', 'due_date',
        'subtotal', 'discount', 'tax', 'total', 'status', 'created_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'tax' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function returnItems(): HasManyThrough
    {
        return $this->hasManyThrough(PurchaseReturnItem::class, PurchaseReturn::class);
    }

    /**
     * Angka hutang dalam sen. Hutang tidak punya kolom saldo; selalu dihitung:
     * total dikurangi pembayaran dikurangi retur. Memakai hasil withSum()
     * (paid_total, returned_total) bila sudah dimuat, supaya daftar tidak N+1.
     *
     * @return array{total:int, paid:int, returned:int, outstanding:int}
     */
    public function payableCents(): array
    {
        $paid = array_key_exists('paid_total', $this->attributes)
            ? $this->attributes['paid_total']
            : $this->payments()->sum('amount');
        $returned = array_key_exists('returned_total', $this->attributes)
            ? $this->attributes['returned_total']
            : $this->returnItems()->sum('purchase_return_items.amount');

        $total = Money::toCents($this->attributes['total'] ?? 0);
        $paidCents = Money::toCents($paid);
        $returnedCents = Money::toCents($returned);

        return [
            'total' => $total,
            'paid' => $paidCents,
            'returned' => $returnedCents,
            'outstanding' => $total - $paidCents - $returnedCents,
        ];
    }
}
