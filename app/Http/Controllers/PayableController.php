<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierPaymentRequest;
use App\Http\Resources\PurchaseResource;
use App\Http\Resources\SupplierPaymentResource;
use App\Services\PayableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayableController extends Controller
{
    public function __construct(protected PayableService $payables)
    {
    }

    /** Ringkasan hutang per supplier: total, jatuh tempo, terlambat. */
    public function summary(Request $request): JsonResponse
    {
        $days = min(max((int) $request->query('due_within_days', 7), 0), 365);

        return response()->json(['success' => true, 'data' => $this->payables->summaryBySupplier($days)]);
    }

    /** Pembelian yang belum lunas. Filter: supplier_id, status (unpaid, partial, overdue), search. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'supplier_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:unpaid,partial,overdue'],
        ]);

        $rows = $this->payables->listOpen(
            $request->only(['supplier_id', 'status', 'search']),
            min(max((int) $request->query('per_page', 15), 1), 100)
        );

        return response()->json([
            'success' => true,
            'data' => PurchaseResource::collection($rows->items()),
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

    /** Riwayat pembayaran satu pembelian. */
    public function payments(string $id): JsonResponse
    {
        $history = $this->payables->history((int) $id);
        abort_if(! $history, 404, 'Pembelian tidak ditemukan.');

        return response()->json([
            'success' => true,
            'data' => [
                'purchase' => new PurchaseResource($history['purchase']),
                'payments' => SupplierPaymentResource::collection($history['payments']),
            ],
        ]);
    }

    public function pay(StoreSupplierPaymentRequest $request, string $id): JsonResponse
    {
        $payment = $this->payables->pay((int) $id, $request->validated(), $request->user()->id);
        $purchase = $this->payables->history((int) $id)['purchase'];

        return response()->json([
            'success' => true,
            'data' => [
                'payment' => new SupplierPaymentResource($payment),
                'purchase' => new PurchaseResource($purchase),
            ],
            'message' => 'Pembayaran berhasil dicatat.',
        ], 201);
    }
}
