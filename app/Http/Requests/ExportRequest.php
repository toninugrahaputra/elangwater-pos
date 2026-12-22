<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filter ekspor. Nama dan arti filter sama dengan endpoint daftarnya.
 * `status` bergantung dataset: pembelian (pending, completed, cancelled) atau hutang (unpaid, partial, overdue).
 */
class ExportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware permission reports.export.
    }

    public function rules(): array
    {
        $statuses = match ($this->route('dataset')) {
            'purchases' => ['pending', 'completed', 'cancelled'],
            'payables' => ['unpaid', 'partial', 'overdue'],
            'sales' => ['completed', 'cancelled'],
            default => [],
        };

        return [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'supplier_id' => ['nullable', 'integer'],
            'warehouse_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in($statuses)],
        ];
    }

    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'status.in' => 'Status tidak dikenal untuk laporan ini.',
        ];
    }
}
