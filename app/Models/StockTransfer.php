<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class StockTransfer extends Model
{
    public const STATUSES = ['sent', 'received', 'cancelled'];

    protected $fillable = [
        'transfer_number', 'from_warehouse_id', 'to_warehouse_id', 'status', 'notes',
        'sent_by', 'closed_by', 'closed_at', 'closing_note',
    ];

    protected $casts = ['closed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Transfer gudang tidak boleh dihapus.'));
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class)->orderBy('product_name');
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
