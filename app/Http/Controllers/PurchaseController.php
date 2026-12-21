<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function __construct(protected PurchaseService $purchaseService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);
        $search = $request->input('search');

        $purchases = $this->purchaseService->getQuery()
            ->when($search, function ($query, $search) {
                // Dikelompokkan agar kondisi OR tidak merusak filter lain.
                return $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('items.product', fn ($p) => $p->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%"));
                });
            })
            ->when($request->input('supplier_id'), fn ($q, $v) => $q->where('supplier_id', $v))
            ->when($request->input('warehouse_id'), fn ($q, $v) => $q->where('warehouse_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('payment_status'), fn ($q, $v) => $q->where('payment_status', $v))
            ->when($request->input('date_from'), fn ($q, $v) => $q->whereDate('purchase_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->whereDate('purchase_date', '<=', $v))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => PurchaseResource::collection($purchases->items()),
            'meta' => [
                'current_page' => $purchases->currentPage(),
                'from' => $purchases->firstItem(),
                'last_page' => $purchases->lastPage(),
                'per_page' => $purchases->perPage(),
                'to' => $purchases->lastItem(),
                'total' => $purchases->total(),
            ],
        ]);
    }

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        $purchase = $this->purchaseService->create($request->validated(), $request->user()->id);

        return $this->respond($purchase, 'Pembelian berhasil dibuat.', 201);
    }

    public function show(string $id): JsonResponse
    {
        return $this->respond($this->purchaseService->find($id));
    }

    public function update(UpdatePurchaseRequest $request, string $id): JsonResponse
    {
        return $this->respond($this->purchaseService->update($id, $request->validated()), 'Pembelian berhasil diperbarui.');
    }

    /** Terima barang: pending menjadi completed dan stok gudang tujuan bertambah. */
    public function receive(string $id): JsonResponse
    {
        return $this->respond($this->purchaseService->receive($id), 'Barang diterima dan stok bertambah.');
    }

    public function cancel(string $id): JsonResponse
    {
        return $this->respond($this->purchaseService->cancel($id), 'Pembelian dibatalkan.');
    }

    public function destroy(string $id): JsonResponse
    {
        abort_if(! $this->purchaseService->delete($id), 404, 'Pembelian tidak ditemukan.');

        return response()->json(['success' => true, 'data' => null, 'message' => 'Pembelian dihapus.']);
    }

    private function respond($purchase, ?string $message = null, int $status = 200): JsonResponse
    {
        abort_if(! $purchase, 404, 'Pembelian tidak ditemukan.');

        return response()->json([
            'success' => true,
            'data' => new PurchaseResource($purchase),
            'message' => $message,
        ], $status);
    }
}
