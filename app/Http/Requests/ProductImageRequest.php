<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization handled by middleware
    }

    public function rules(): array
    {
        return [
            // Batas dimensi menjaga pemakaian memori GD (sekitar 4 byte per piksel).
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Pilih gambar terlebih dahulu.',
            'image.uploaded' => 'Gambar gagal diunggah. Coba lagi dengan berkas yang lebih kecil.',
            'image.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar paling besar 5 MB.',
            'image.dimensions' => 'Dimensi gambar paling besar 4000 x 4000 piksel.',
        ];
    }
}
