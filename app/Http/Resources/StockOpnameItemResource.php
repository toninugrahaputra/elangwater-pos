<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockOpnameItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->product_name,
            'sku' => $this->sku,
            'unit' => $this->unit,
            'physical_qty' => $this->physical_qty,
            // Kosong sampai barang dihitung, supaya petugas tidak sekadar menyalin angka sistem.
            'system_qty' => $this->system_qty,
            'difference' => $this->difference(),
            'reason' => $this->reason,
            'note' => $this->note,
            // Berdasarkan harga beli, jadi hanya untuk yang menyetujui.
            'difference_value' => $this->when($request->user()->can('stock-mutations.approve'), fn () => $this->difference() === null ? null : $this->difference() * (float) $this->cost_price),
        ];
    }
}
