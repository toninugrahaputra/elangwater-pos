<?php

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Retur pembelian ke supplier. Tidak boleh diubah atau dihapus; koreksi dengan retur baru.
 */
class PurchaseReturn extends Model
{
    use HasFactory, ImmutableRecord;

    protected $fillable = ['return_number', 'purchase_id', 'return_date', 'notes', 'created_by'];

    protected $casts = ['return_date' => 'datetime'];

    protected static function immutableMessage(string $action): string
    {
        return "Retur pembelian tidak boleh {$action}. Koreksi dengan retur baru.";
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
