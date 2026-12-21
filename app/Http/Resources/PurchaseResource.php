<?php

namespace App\Http\Resources;

use App\Models\Purchase;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cents = $this->payableCents();
        $overdue = $this->status === Purchase::STATUS_COMPLETED
            && $cents['outstanding'] > 0
            && $this->due_date !== null
            && $this->due_date->lt(today());

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'supplier_id' => $this->supplier_id,
            'supplier' => $this->whenLoaded('supplier', fn () => $this->supplier ? [
                'id' => $this->supplier->id,
                'code' => $this->supplier->code,
                'name' => $this->supplier->name,
                'phone' => $this->supplier->phone,
            ] : null),
            'warehouse_id' => $this->warehouse_id,
            'warehouse' => $this->whenLoaded('warehouse', fn () => $this->warehouse ? [
                'id' => $this->warehouse->id,
                'code' => $this->warehouse->code,
                'name' => $this->warehouse->name,
            ] : null),
            'purchase_date' => $this->purchase_date?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'total' => $this->total,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            // Turunan: total dikurangi pembayaran dikurangi retur. Negatif berarti kelebihan bayar.
            'paid_total' => Money::fromCents($cents['paid']),
            'returned_total' => Money::fromCents($cents['returned']),
            'outstanding' => Money::fromCents($cents['outstanding']),
            'is_overdue' => $overdue,
            'items' => PurchaseItemResource::collection($this->whenLoaded('items')),
            'created_by' => $this->created_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
