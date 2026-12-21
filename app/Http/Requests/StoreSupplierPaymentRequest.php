<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission payables.pay.
    }

    public function rules(): array
    {
        return [
            // Rupiah dengan paling banyak 2 desimal. Batas atas (sisa hutang) dicek di service.
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'paid_at' => ['nullable', 'date'],
            'method' => ['required', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Jumlah pembayaran wajib diisi.',
            'amount.numeric' => 'Jumlah pembayaran harus berupa angka.',
            'amount.gt' => 'Jumlah pembayaran harus lebih dari nol.',
            'amount.decimal' => 'Jumlah pembayaran paling banyak 2 angka desimal.',
            'method.required' => 'Metode pembayaran wajib diisi.',
        ];
    }
}
