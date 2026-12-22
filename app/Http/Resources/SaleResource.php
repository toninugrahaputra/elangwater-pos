<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
{
    /** Harga beli sengaja tidak dikirim. */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'sale_date' => $this->sale_date,
            'subtotal' => $this->subtotal,
            'discount_percent' => $this->discount_percent,
            'discount' => $this->discount,
            'total' => $this->total,
            'payment_method' => $this->payment_method,
            'paid_amount' => $this->paid_amount,
            'change_amount' => $this->change_amount,
            'status' => $this->status,
            'cancel_reason' => $this->cancel_reason,
            'cancelled_at' => $this->cancelled_at,
            'cancelled_by' => $this->canceller?->name,
            'cashier' => $this->cashier?->name,
            'customer' => $this->customer?->only(['id', 'name', 'phone', 'address']),
            'created_at' => $this->created_at,
            'delivery' => $this->delivery ? [
                'id' => $this->delivery->id,
                'number' => $this->delivery->delivery_number,
                'status' => $this->delivery->status,
                'recipient_name' => $this->delivery->recipient_name,
                'address' => $this->delivery->address,
            ] : null,
            'items' => $this->items->map(fn ($i) => [
                'product_id' => $i->product_id,
                'name' => $i->product_name,
                'sku' => $i->sku,
                'unit' => $i->unit,
                'qty' => $i->qty,
                'unit_price' => $i->unit_price,
                'total' => $i->total,
                'promo_name' => $i->promo_name,
                'is_bonus' => $i->is_bonus,
            ]),
        ];
    }
}
