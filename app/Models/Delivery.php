<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/** Delivery Order. Tidak memotong stok: stok sudah dipotong saat penjualan dibayar. */
class Delivery extends Model
{
    public const STATUSES = ['waiting', 'shipping', 'delivered', 'failed', 'cancelled'];

    protected $fillable = [
        'delivery_number', 'sale_id', 'status', 'recipient_name', 'phone', 'address', 'scheduled_date',
        'driver_name', 'notes', 'received_by', 'proof_path', 'shipped_at', 'delivered_at', 'created_by',
    ];

    protected $casts = ['shipped_at' => 'datetime', 'delivered_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Delivery Order tidak boleh dihapus.'));
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DeliveryLog::class)->orderBy('id');
    }
}
