<?php

namespace App\Http\Requests;

use App\Models\Sale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission pos.checkout.
    }

    /** Harga tidak diterima dari klien. expected_total hanya pembanding dengan hitungan server. */
    public function rules(): array
    {
        return [
            'client_ref' => ['required', 'uuid'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'discount_percent' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'payment_method' => ['required', Rule::in(Sale::PAYMENT_METHODS)],
            'cash_received' => ['nullable', 'required_if:payment_method,cash', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'expected_total' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('is_active', 1)],
            'delivery' => ['nullable', 'array'],
        ] + ($this->filled('delivery') ? collect(DeliveryRequest::fields())->mapWithKeys(fn ($rules, $key) => ["delivery.{$key}" => $rules])->all() : []);
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang masih kosong.',
            'items.*.qty.min' => 'Jumlah barang minimal 1.',
            'items.*.product_id.exists' => 'Ada produk yang sudah dihapus. Muat ulang halaman kasir.',
            'discount_percent.between' => 'Diskon harus antara 0 dan 100 persen.',
            'discount_percent.decimal' => 'Diskon paling banyak 2 angka di belakang koma.',
            'payment_method.in' => 'Metode pembayaran tidak dikenal.',
            'customer_id.exists' => 'Pelanggan ini sudah tidak aktif. Pilih pelanggan lain.',
            'cash_received.required_if' => 'Isi uang yang diterima.',
        ] + DeliveryRequest::texts('delivery.');
    }
}
