<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'delivery_number' => $this->delivery_number,
            'status' => $this->status,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'address' => $this->address,
            'scheduled_date' => $this->scheduled_date,
            'driver_name' => $this->driver_name,
            'notes' => $this->notes,
            'received_by' => $this->received_by,
            'shipped_at' => $this->shipped_at,
            'delivered_at' => $this->delivered_at,
            // Penanda versi agar browser tidak menampilkan foto lama setelah diganti.
            'proof_url' => $this->proof_path ? "/api/deliveries/{$this->id}/proof?v=".substr(md5($this->proof_path), 0, 8) : null,
            'invoice_number' => $this->sale->invoice_number,
            'cashier' => $this->sale->cashier?->name,
            'items' => $this->sale->items->map(fn ($i) => ['name' => $i->product_name, 'sku' => $i->sku, 'unit' => $i->unit, 'qty' => $i->qty]),
            'logs' => $this->logs->map(fn ($l) => ['status' => $l->status, 'note' => $l->note, 'user' => $l->user?->name, 'at' => $l->created_at]),
        ];
    }
}
