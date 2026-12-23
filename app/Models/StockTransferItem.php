<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockTransferItem extends Model
{
    protected $fillable = ['product_id', 'product_name', 'sku', 'unit', 'qty', 'received_qty'];

    protected $casts = ['qty' => 'integer', 'received_qty' => 'integer'];
}
