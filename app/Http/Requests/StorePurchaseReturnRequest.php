<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission purchase-returns.create.
    }

    /** Nilai retur tidak diterima dari klien; dihitung server dari harga pembelian. */
    public function rules(): array
    {
        return [
            'purchase_id' => ['required', 'integer', 'exists:purchases,id'],
            'return_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id', 'distinct'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'purchase_id.required' => 'Pembelian wajib dipilih.',
            'purchase_id.exists' => 'Pembelian tidak ditemukan.',
            'items.required' => 'Minimal satu barang harus diretur.',
            'items.min' => 'Minimal satu barang harus diretur.',
            'items.*.qty.min' => 'Jumlah retur minimal 1.',
            'items.*.qty.integer' => 'Jumlah retur harus berupa bilangan bulat.',
            'items.*.product_id.distinct' => 'Produk yang sama tidak boleh muncul dua kali.',
        ];
    }
}
