<?php

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnItem extends Model
{
    use HasFactory, ImmutableRecord;

    protected $fillable = ['purchase_return_id', 'product_id', 'qty', 'amount'];

    protected $casts = ['qty' => 'integer', 'amount' => 'decimal:2'];

    protected static function immutableMessage(string $action): string
    {
        return "Item retur pembelian tidak boleh {$action}. Koreksi dengan retur baru.";
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
