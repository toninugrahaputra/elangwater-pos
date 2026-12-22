<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class CashTransaction extends Model
{
    protected $fillable = [
        'cash_number', 'type', 'account', 'category', 'transaction_date', 'amount', 'description',
        'created_by', 'cancelled_by', 'cancelled_at', 'cancel_reason',
    ];

    protected $casts = ['amount' => 'decimal:2', 'cancelled_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Catatan kas tidak boleh dihapus. Batalkan dengan alasan.'));
    }
}
