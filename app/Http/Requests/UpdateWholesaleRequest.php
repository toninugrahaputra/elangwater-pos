<?php

namespace App\Http\Requests;

use App\Services\WholesaleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWholesaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission products.edit.
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'min' => ['required', 'array'],
            'min.galon' => ['required', 'integer', 'between:2,10000'],
            'min.karton' => ['required', 'integer', 'between:2,10000'],
            'units' => ['present', 'array', 'max:100'],
            'units.*.name' => ['required', 'string', 'distinct', 'exists:units,name'],
            'units.*.group' => ['nullable', Rule::in(WholesaleService::GROUPS)],
        ];
    }

    public function messages(): array
    {
        return [
            'min.*.required' => 'Minimal jumlah wajib diisi.',
            'min.*.integer' => 'Minimal jumlah harus bilangan bulat.',
            'min.*.between' => 'Minimal jumlah antara 2 dan 10.000.',
            'units.*.name.exists' => 'Ada satuan yang sudah dihapus. Muat ulang halaman.',
        ];
    }
}
