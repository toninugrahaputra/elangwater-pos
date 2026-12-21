<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Status tidak bisa diubah lewat sini; gunakan endpoint receive dan cancel.
 */
class UpdatePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('purchases', 'invoice_number')->ignore($this->route('id'))],
            'supplier_id' => ['sometimes', 'required', 'exists:suppliers,id'],
            'warehouse_id' => ['sometimes', 'required', 'exists:warehouses,id'],
            'purchase_date' => ['sometimes', 'required', 'date'],
            'due_date' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'tax' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items' => ['sometimes', 'required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id', 'distinct'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.cost_price' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ];
    }
}
