<?php

namespace App\Http\Requests;

use App\Services\SaleService;
use Illuminate\Foundation\Http\FormRequest;

class DeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission.
    }

    /** Dipakai juga oleh StoreSaleRequest dengan awalan 'delivery.'. */
    public static function fields(bool $futureOnly = true): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+() .-]{8,30}$/'],
            'address' => ['required', 'string', 'min:5', 'max:500'],
            'scheduled_date' => ['required', 'date_format:Y-m-d', ...($futureOnly ? ['after_or_equal:'.SaleService::today()] : [])],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function texts(string $prefix = ''): array
    {
        return collect([
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'phone.required' => 'No. HP penerima wajib diisi.',
            'phone.regex' => 'No. HP tidak valid.',
            'address.required' => 'Alamat pengiriman wajib diisi.',
            'address.min' => 'Alamat pengiriman terlalu pendek.',
            'scheduled_date.required' => 'Jadwal kirim wajib diisi.',
            'scheduled_date.after_or_equal' => 'Jadwal kirim tidak boleh sebelum hari ini.',
        ])->mapWithKeys(fn ($text, $key) => [$prefix.$key => $text])->all();
    }

    public function rules(): array
    {
        // Saat mengubah DO, jadwal yang sudah lewat boleh tetap dipakai.
        return self::fields(! $this->isMethod('PUT'));
    }

    public function messages(): array
    {
        return self::texts();
    }
}
