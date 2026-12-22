<?php

namespace App\Http\Controllers;

use App\Http\Resources\StockOpnameItemResource;
use App\Http\Resources\StockOpnameResource;
use App\Models\StockOpname;
use App\Services\StockOpnameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockOpnameController extends Controller
{
    public function __construct(protected StockOpnameService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = $this->service->query()->orderByDesc('id')->paginate(min(max((int) $request->input('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => StockOpnameResource::collection($rows->items()),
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
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'product_ids' => ['nullable', 'array', 'max:1000'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
        ], ['warehouse_id.required' => 'Pilih gudang terlebih dahulu.']);

        return $this->respond($this->service->create($data, $request->user()->id), 201);
    }

    public function count(Request $request, int $id, int $itemId): JsonResponse
    {
        $data = $request->validate(
            ['physical_qty' => ['present', 'nullable', 'integer', 'between:0,1000000']],
            ['physical_qty.integer' => 'Jumlah harus bilangan bulat.', 'physical_qty.between' => 'Jumlah tidak boleh kurang dari 0.'],
        );
        $qty = $data['physical_qty'];

        return $this->respondItem($this->service->count($id, $itemId, $qty === null ? null : (int) $qty, $request->user()->id));
    }

    public function explain(Request $request, int $id, int $itemId): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'in:rusak,hilang,salah_catat,lainnya'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->respondItem($this->service->explain($id, $itemId, $data['reason'] ?? null, $data['note'] ?? null));
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        return $this->respond($this->service->submit($id, $request->user()->id));
    }

    public function sendBack(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'min:3', 'max:255']], ['note.required' => 'Tulis apa yang perlu dihitung ulang.', 'note.min' => 'Catatan minimal 3 huruf.']);

        return $this->respond($this->service->sendBack($id, $data['note']));
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        return $this->respond($this->service->approve($id, $request->user()->id));
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        return $this->respond($this->service->cancel($id, $request->user()->id));
    }

    private function respond(?StockOpname $opname, int $status = 200): JsonResponse
    {
        abort_if(! $opname, 404, 'Stock opname tidak ditemukan.');

        return response()->json(['success' => true, 'data' => (new StockOpnameResource($opname))->withItems()], $status);
    }

    private function respondItem($item): JsonResponse
    {
        abort_if(! $item, 404, 'Barang opname tidak ditemukan.');

        return response()->json(['success' => true, 'data' => new StockOpnameItemResource($item)]);
    }
}
