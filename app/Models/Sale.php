<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Penjualan kasir. Tidak boleh dihapus; satu-satunya perubahan setelah dibuat
 * adalah pembatalan lewat SaleService::cancel().
 */
class Sale extends Model
{
    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAYMENT_METHODS = ['cash', 'qris', 'transfer'];

    protected $fillable = [
        'invoice_number', 'client_ref', 'warehouse_id', 'customer_id', 'sale_date', 'subtotal', 'discount_percent',
        'discount', 'total', 'payment_method', 'paid_amount', 'change_amount', 'status', 'created_by',
        'cancelled_by', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Penjualan tidak boleh dihapus. Batalkan transaksinya.'));
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
