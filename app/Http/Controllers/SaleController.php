<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Sale;
use App\Services\SaleReportService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function __construct(protected SaleService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request);
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $status = $request->input('status');
        $method = $request->input('payment_method');

        $rows = $this->service->query()
            ->whereBetween('sale_date', [$from, $to])
            ->when($request->input('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%{$s}%")
                ->orWhereHas('cashier', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                ->orWhereHas('items', fn ($i) => $i->where('product_name', 'like', "%{$s}%"))))
            ->when(in_array($status, [Sale::STATUS_COMPLETED, Sale::STATUS_CANCELLED], true), fn ($q) => $q->where('status', $status))
            ->when(in_array($method, Sale::PAYMENT_METHODS, true), fn ($q) => $q->where('payment_method', $method))
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => SaleResource::collection($rows->items()),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'from' => $rows->firstItem(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'to' => $rows->lastItem(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $this->service->summary(...$this->range($request))]);
    }

    public function report(Request $request, SaleReportService $reports): JsonResponse
    {
        $type = $request->validate(['type' => ['required', Rule::in(SaleReportService::TYPES)]])['type'];

        return response()->json(['success' => true, 'data' => $reports->report($type, ...$this->range($request))]);
    }

    public function show(int $id): JsonResponse
    {
        $sale = $this->service->find($id);
        abort_if(! $sale, 404, 'Penjualan tidak ditemukan.');

        return response()->json(['success' => true, 'data' => new SaleResource($sale)]);
    }

    public function store(StoreSaleRequest $request): JsonResponse
    {
        $sale = $this->service->checkout($request->validated(), $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => new SaleResource($sale),
            'message' => 'Transaksi tersimpan.',
        ], 201);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(
            ['reason' => ['required', 'string', 'min:3', 'max:255']],
            ['reason.required' => 'Alasan pembatalan wajib diisi.', 'reason.min' => 'Alasan minimal 3 huruf.'],
        );
        $sale = $this->service->cancel($id, trim($data['reason']), $request->user()->id);
        abort_if(! $sale, 404, 'Penjualan tidak ditemukan.');

        return response()->json([
            'success' => true,
            'data' => new SaleResource($sale),
            'message' => "{$sale->invoice_number} dibatalkan dan stok dikembalikan.",
        ]);
    }

    /** Tanpa filter berarti hari ini menurut jam toko. */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $from = $data['date_from'] ?? $data['date_to'] ?? SaleService::today();
        $to = $data['date_to'] ?? $from;

        return $from <= $to ? [$from, $to] : [$to, $from];
    }
}
