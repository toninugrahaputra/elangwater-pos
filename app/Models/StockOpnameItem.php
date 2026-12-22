<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockOpnameItem extends Model
{
    protected $fillable = [
        'product_id', 'product_name', 'sku', 'unit', 'physical_qty', 'system_qty',
        'cost_price', 'reason', 'note', 'counted_by', 'counted_at',
    ];

    protected $casts = ['physical_qty' => 'integer', 'system_qty' => 'integer', 'counted_at' => 'datetime'];

    /** Selisih fisik terhadap sistem; null bila belum dihitung. */
    public function difference(): ?int
    {
        return $this->physical_qty === null ? null : $this->physical_qty - $this->system_qty;
    }
}
