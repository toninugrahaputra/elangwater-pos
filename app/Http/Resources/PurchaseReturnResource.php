<?php

namespace App\Http\Resources;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseReturnResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $totalCents = $this->relationLoaded('items')
            ? $this->items->sum(fn ($i) => Money::toCents($i->amount))
            : null;

        return [
            'id' => $this->id,
            'return_number' => $this->return_number,
            'purchase_id' => $this->purchase_id,
            'purchase' => $this->whenLoaded('purchase', fn () => $this->purchase ? [
                'id' => $this->purchase->id,
                'invoice_number' => $this->purchase->invoice_number,
                'supplier' => $this->purchase->supplier ? [
                    'id' => $this->purchase->supplier->id,
                    'code' => $this->purchase->supplier->code,
                    'name' => $this->purchase->supplier->name,
                ] : null,
            ] : null),
            'return_date' => $this->return_date,
            'notes' => $this->notes,
            'total_amount' => $totalCents === null ? null : Money::fromCents($totalCents),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'product' => $i->product ? ['id' => $i->product->id, 'name' => $i->product->name, 'sku' => $i->product->sku] : null,
                'qty' => $i->qty,
                'amount' => $i->amount,
            ])),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null),
            'created_at' => $this->created_at,
        ];
    }
}
