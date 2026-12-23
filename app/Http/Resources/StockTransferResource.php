<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transfer_number' => $this->transfer_number,
            'status' => $this->status,
            'from_warehouse' => $this->fromWarehouse->name,
            'to_warehouse' => $this->toWarehouse->name,
            'notes' => $this->notes,
            'sent_at' => $this->created_at,
            'sent_by' => $this->sender?->name,
            'closed_at' => $this->closed_at,
            'closed_by' => $this->closer?->name,
            'closing_note' => $this->closing_note,
            'has_difference' => $this->status === 'received' && $this->items->contains(fn ($i) => $i->received_qty !== $i->qty),
            'items' => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->product_name,
                'sku' => $i->sku,
                'unit' => $i->unit,
                'qty' => $i->qty,
                'received_qty' => $i->received_qty,
            ])->values(),
        ];
    }
}
