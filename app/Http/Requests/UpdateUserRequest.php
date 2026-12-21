<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Role dan status aktif sengaja tidak bisa diubah lewat sini; keduanya punya
 * endpoint sendiri karena memicu aturan "superadmin terakhir".
 */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('id'))],
            'password' => ['nullable', 'string', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'Email sudah dipakai user lain.'];
    }
}
