<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeliveryRequest;
use App\Http\Resources\DeliveryResource;
use App\Models\Delivery;
use App\Services\DeliveryService;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeliveryController extends Controller
{
    private const PHOTO = ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4000,max_height=4000'];

    private const PHOTO_TEXTS = [
        'photo.required' => 'Pilih foto terlebih dahulu.',
        'photo.uploaded' => 'Foto gagal diunggah. Coba lagi dengan berkas yang lebih kecil.',
        'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
        'photo.max' => 'Ukuran foto paling besar 5 MB.',
        'photo.dimensions' => 'Dimensi foto paling besar 4000 x 4000 piksel.',
    ];

    public function __construct(protected DeliveryService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status');
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $rows = $this->service->query()
            ->when(in_array($status, Delivery::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('delivery_number', 'like', "%{$s}%")
                ->orWhere('recipient_name', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")
                ->orWhere('address', 'like', "%{$s}%")
                ->orWhere('driver_name', 'like', "%{$s}%")
                ->orWhereHas('sale', fn ($i) => $i->where('invoice_number', 'like', "%{$s}%"))))
            // Yang masih harus dikerjakan di atas, jadwal terdekat lebih dulu.
            ->orderByRaw("case status when 'shipping' then 0 when 'failed' then 1 when 'waiting' then 2 else 3 end")
            ->orderByRaw("case when status in ('delivered', 'cancelled') then null else scheduled_date end")
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => DeliveryResource::collection($rows->items()),
            'counts' => $this->service->counts(),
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

    public function show(int $id): JsonResponse
    {
        return $this->respond($this->service->find($id));
    }

    public function store(DeliveryRequest $request, int $saleId): JsonResponse
    {
        return $this->respond($this->service->createForSale($saleId, $request->validated(), $request->user()->id), 201, 'Penjualan tidak ditemukan.');
    }

    public function update(DeliveryRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->service->update($id, $request->validated(), $request->user()->id));
    }

    public function ship(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['driver_name' => ['required', 'string', 'max:100']], ['driver_name.required' => 'Nama driver wajib diisi.']);

        return $this->respond($this->service->ship($id, $data['driver_name'], $request->user()->id));
    }

    public function deliver(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(
            ['received_by' => ['required', 'string', 'max:100'], 'photo' => ['nullable', ...self::PHOTO]],
            ['received_by.required' => 'Nama penerima wajib diisi.'] + self::PHOTO_TEXTS,
        );

        return $this->respond($this->service->deliver($id, $data['received_by'], $request->file('photo'), $request->user()->id));
    }

    public function fail(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']], ['reason.required' => 'Alasan gagal wajib diisi.', 'reason.min' => 'Alasan minimal 3 huruf.']);

        return $this->respond($this->service->fail($id, $data['reason'], $request->user()->id));
    }

    public function reschedule(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(
            ['scheduled_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.SaleService::today()]],
            DeliveryRequest::texts(),
        );

        return $this->respond($this->service->reschedule($id, $data['scheduled_date'], $request->user()->id));
    }

    public function uploadProof(Request $request, int $id): JsonResponse
    {
        $request->validate(['photo' => ['required', ...self::PHOTO]], self::PHOTO_TEXTS);

        return $this->respond($this->service->attachProof($id, $request->file('photo'), $request->user()->id));
    }

    public function proof(int $id): StreamedResponse
    {
        $path = Delivery::query()->whereKey($id)->value('proof_path');
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404, 'Foto bukti tidak ditemukan.');

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    private function respond(?Delivery $delivery, int $status = 200, string $missing = 'Delivery Order tidak ditemukan.'): JsonResponse
    {
        abort_if(! $delivery, 404, $missing);

        return response()->json(['success' => true, 'data' => new DeliveryResource($delivery)], $status);
    }
}
