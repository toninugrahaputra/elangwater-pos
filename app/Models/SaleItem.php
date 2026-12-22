<?php

namespace App\Models;

use App\Models\Concerns\ImmutableRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use ImmutableRecord;

    protected $fillable = [
        'sale_id', 'product_id', 'product_name', 'sku', 'unit', 'qty',
        'unit_price', 'cost_price', 'total', 'promo_name', 'is_bonus',
    ];

    protected $casts = [
        'qty' => 'integer',
        'unit_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'total' => 'decimal:2',
        'is_bonus' => 'boolean',
    ];

    protected static function immutableMessage(string $action): string
    {
        return "Item penjualan tidak boleh {$action}. Batalkan transaksinya.";
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
