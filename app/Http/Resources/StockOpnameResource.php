<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockOpnameResource extends JsonResource
{
    public bool $withItems = false;

    public function withItems(): static
    {
        $this->withItems = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'opname_number' => $this->opname_number,
            'status' => $this->status,
            'scope' => $this->scope,
            'warehouse' => $this->warehouse->name,
            'review_note' => $this->review_note,
            'created_at' => $this->created_at,
            'created_by' => $this->creator?->name,
            'submitted_at' => $this->submitted_at,
            'submitted_by' => $this->submitter?->name,
            'closed_at' => $this->closed_at,
            'closed_by' => $this->closer?->name,
            'total_items' => $this->items->count(),
            'counted_items' => $this->items->whereNotNull('physical_qty')->count(),
            'different_items' => $this->items->filter(fn ($i) => (bool) $i->difference())->count(),
            'items' => $this->when($this->withItems, fn () => StockOpnameItemResource::collection($this->items)),
        ];
    }
}
