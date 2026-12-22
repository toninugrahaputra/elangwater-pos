<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class StockOpname extends Model
{
    public const STATUSES = ['counting', 'submitted', 'approved', 'cancelled'];

    protected $fillable = [
        'opname_number', 'warehouse_id', 'status', 'scope', 'review_note',
        'created_by', 'submitted_by', 'submitted_at', 'closed_by', 'closed_at',
    ];

    protected $casts = ['submitted_at' => 'datetime', 'closed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Stock opname tidak boleh dihapus.'));
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class)->orderBy('product_name');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
