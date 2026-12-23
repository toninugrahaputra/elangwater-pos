<?php

namespace App\Http\Controllers;

use App\Http\Resources\StockTransferResource;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockTransferController extends Controller
{
    public function __construct(protected StockTransferService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::in(StockTransfer::STATUSES)]]);
        $rows = $this->service->query()
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => StockTransferResource::collection($rows->items()),
            'meta' => [
                'current_page' => $rows->currentPage(), 'from' => $rows->firstItem(), 'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(), 'to' => $rows->lastItem(), 'total' => $rows->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return $this->respond($this->service->find($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'integer', 'different:from_warehouse_id', 'exists:warehouses,id'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'between:1,1000000'],
        ], [
            'from_warehouse_id.required' => 'Pilih gudang asal.',
            'to_warehouse_id.required' => 'Pilih gudang tujuan.',
            'to_warehouse_id.different' => 'Gudang tujuan harus berbeda dari gudang asal.',
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.*.product_id.required' => 'Pilih barangnya.',
            'items.*.product_id.distinct' => 'Barang ini sudah ada di baris lain.',
            'items.*.qty.required' => 'Isi jumlahnya.',
            'items.*.qty.integer' => 'Jumlah harus bilangan bulat.',
            'items.*.qty.between' => 'Jumlah minimal 1.',
        ]);

        return $this->respond($this->service->send($data, $request->user()->id), 201);
    }

    public function receive(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:200'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.received_qty' => ['required', 'integer', 'between:0,1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'items.*.received_qty.required' => 'Isi jumlah diterima untuk semua barang.',
            'items.*.received_qty.integer' => 'Jumlah diterima harus bilangan bulat.',
            'items.*.received_qty.between' => 'Jumlah diterima tidak boleh kurang dari 0.',
        ]);
        $received = collect($data['items'])->mapWithKeys(fn ($i) => [(int) $i['id'] => (int) $i['received_qty']])->all();

        return $this->respond($this->service->receive($id, $received, $data['note'] ?? null, $request->user()->id));
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:255']], ['note.required' => 'Tulis alasan pembatalan.', 'note.min' => 'Alasan minimal 3 huruf.']);

        return $this->respond($this->service->cancel($id, $data['note'], $request->user()->id));
    }

    private function respond(?StockTransfer $transfer, int $status = 200): JsonResponse
    {
        abort_if(! $transfer, 404, 'Transfer tidak ditemukan.');

        return response()->json(['success' => true, 'data' => new StockTransferResource($transfer)], $status);
    }
}
