<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Http\Resources\PurchaseResource;
use App\Http\Resources\PurchaseReturnResource;
use App\Services\PurchaseReturnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Hanya index, show, dan store. Retur tidak punya update dan delete karena
 * merupakan catatan keuangan; koreksi dilakukan dengan retur baru.
 */
class PurchaseReturnController extends Controller
{
    public function __construct(protected PurchaseReturnService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $rows = $this->service->query()
            ->when($request->input('search'), function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('return_number', 'like', "%{$search}%")
                        ->orWhereHas('purchase', fn ($p) => $p->where('invoice_number', 'like', "%{$search}%")
                            ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%")));
                });
            })
            ->when($request->input('purchase_id'), fn ($q, $v) => $q->where('purchase_id', $v))
            ->when($request->input('supplier_id'), fn ($q, $v) => $q->whereHas('purchase', fn ($p) => $p->where('supplier_id', $v)))
            ->when($request->input('date_from'), fn ($q, $v) => $q->whereDate('return_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->whereDate('return_date', '<=', $v))
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => PurchaseReturnResource::collection($rows->items()),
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

    public function show(string $id): JsonResponse
    {
        $return = $this->service->find((int) $id);
        abort_if(! $return, 404, 'Retur pembelian tidak ditemukan.');

        return response()->json(['success' => true, 'data' => new PurchaseReturnResource($return)]);
    }

    public function store(StorePurchaseReturnRequest $request): JsonResponse
    {
        $return = $this->service->create($request->validated(), $request->user()->id);

        return response()->json([
            'success' => true,
            'data' => new PurchaseReturnResource($return),
            'message' => 'Retur pembelian berhasil dicatat. Stok berkurang dan hutang supplier disesuaikan.',
        ], 201);
    }

    /** Untuk form retur: sisa jumlah yang masih bisa diretur per produk. */
    public function returnable(string $id): JsonResponse
    {
        $result = $this->service->returnable((int) $id);
        abort_if(! $result, 404, 'Pembelian tidak ditemukan.');

        return response()->json([
            'success' => true,
            'data' => [
                'purchase' => new PurchaseResource($result['purchase']),
                'lines' => $result['lines'],
            ],
        ]);
    }
}
