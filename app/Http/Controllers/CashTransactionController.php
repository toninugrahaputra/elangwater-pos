<?php

namespace App\Http\Controllers;

use App\Services\CashService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CashTransactionController extends Controller
{
    public function __construct(protected CashService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate($this->range() + [
            'type' => ['nullable', 'in:in,out'],
            'account' => ['nullable', 'in:cash,bank'],
            'category' => ['nullable', Rule::in(array_keys(CashService::categories()))],
        ]);
        $rows = $this->service->list($filters, min(max((int) $request->input('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => array_map(fn ($r) => [
                'manual_id' => $r->manual_id,
                'number' => $r->number,
                'date' => $r->date,
                'type' => $r->type,
                'account' => $r->account,
                'category' => CashService::categories()[$r->category] ?? $r->category,
                'description' => $r->description,
                'amount' => $r->amount,
                'user' => $r->user_name,
                'cancelled' => (bool) $r->cancelled,
                'cancel_reason' => $r->cancel_reason,
            ], $rows->items()),
            'balances' => $this->service->balances($filters['date_from'], $filters['date_to']),
            'meta' => [
                'current_page' => $rows->currentPage(), 'from' => $rows->firstItem(), 'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(), 'to' => $rows->lastItem(), 'total' => $rows->total(),
            ],
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $data = $request->validate($this->range() + ['type' => ['required', Rule::in(CashService::REPORTS)]]);

        return response()->json(['success' => true, 'data' => $this->service->report($data['type'], $data['date_from'], $data['date_to'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $categories = ['in' => CashService::IN, 'out' => CashService::OUT][$request->input('type')] ?? [];
        $data = $request->validate([
            'type' => ['required', 'in:in,out,transfer'],
            'account' => ['required', 'in:cash,bank'],
            'category' => ['exclude_if:type,transfer', 'required', Rule::in(array_keys($categories))],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.SaleService::today()],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.min' => 'Jumlah harus lebih dari nol.',
            'amount.decimal' => 'Jumlah paling banyak 2 angka di belakang koma.',
            'category.required' => 'Pilih kategori.',
            'category.in' => 'Kategori tidak sesuai jenisnya.',
            'transaction_date.required' => 'Tanggal wajib diisi.',
            'transaction_date.before_or_equal' => 'Tanggal tidak boleh setelah hari ini.',
        ]);

        return response()->json(['success' => true, 'data' => $this->service->create($data, $request->user()->id)->only(['id', 'cash_number'])], 201);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']], ['reason.required' => 'Alasan wajib diisi.', 'reason.min' => 'Alasan minimal 3 huruf.']);
        $row = $this->service->cancel($id, $data['reason'], $request->user()->id);
        abort_if(! $row, 404, 'Catatan kas tidak ditemukan.');

        return response()->json(['success' => true, 'data' => $row->only(['id', 'cash_number'])]);
    }

    private function range(): array
    {
        return [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
