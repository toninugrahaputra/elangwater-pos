<?php

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembayaran hutang ke supplier. Tidak boleh diubah atau dihapus (lihat ImmutableRecord).
 */
class SupplierPayment extends Model
{
    use HasFactory, ImmutableRecord;

    protected $fillable = ['purchase_id', 'paid_at', 'amount', 'method', 'reference', 'notes', 'created_by'];

    protected $casts = [
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
    ];

    protected static function immutableMessage(string $action): string
    {
        return "Pembayaran supplier tidak boleh {$action}. Koreksi dengan retur pembelian.";
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
