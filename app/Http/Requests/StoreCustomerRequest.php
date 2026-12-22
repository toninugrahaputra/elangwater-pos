<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission.
    }

    /** Spasi dan tanda hubung dibuang supaya nomor yang sama tidak terdaftar dua kali. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $phone = preg_replace('/[\s\-().]+/', '', $this->input('phone'));
            $this->merge(['phone' => preg_replace('/^(\+?62)(?=8)/', '0', $phone) ?: null]);
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^\+?[0-9]{8,15}$/', Rule::unique('customers', 'phone')->ignore($this->route('id'))],
            'address' => ['nullable', 'string', 'min:5', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'phone.regex' => 'No. HP tidak valid.',
            'phone.unique' => 'No. HP ini sudah dipakai pelanggan lain.',
            'address.min' => 'Alamat terlalu pendek.',
        ];
    }
}
