<?php

namespace App\Http\Requests;

use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Ganti kata sandi akun sendiri. Kebenaran kata sandi saat ini diperiksa di service,
 * setelah aturan bentuk di bawah lolos.
 */
class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Hanya user yang sudah login (auth:sanctum); tanpa permission khusus.
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => [
                'required', 'string', 'confirmed', 'different:current_password',
                Password::min(PasswordPolicy::MIN_LENGTH),
                'max:'.PasswordPolicy::MAX_LENGTH,
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (is_string($value) && PasswordPolicy::isWeak($value)) {
                        $fail('Kata sandi baru terlalu mudah ditebak. Gunakan kombinasi yang lebih unik.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'password.min' => 'Kata sandi baru minimal '.PasswordPolicy::MIN_LENGTH.' karakter.',
            'password.max' => 'Kata sandi baru paling banyak '.PasswordPolicy::MAX_LENGTH.' karakter.',
        ];
    }
}
