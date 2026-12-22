<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(protected CustomerService $customerService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->getQuery()
            ->when($request->input('search'), fn ($query, $search) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")))
            ->when($request->boolean('active'), fn ($query) => $query->where('is_active', true))
            ->orderBy('name')->orderBy('id')
            ->paginate(min(max((int) $request->input('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => CustomerResource::collection($customers->items()),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'from' => $customers->firstItem(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'to' => $customers->lastItem(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function report(Request $request): JsonResponse
    {
        $type = $request->validate(['type' => ['required', Rule::in(CustomerService::REPORTS)]])['type'];

        return response()->json(['success' => true, 'data' => $this->customerService->report($type)]);
    }

    public function history(int $id): JsonResponse
    {
        $history = $this->customerService->history($id);
        abort_if(! $history, 404, 'Pelanggan tidak ditemukan.');

        return response()->json(['success' => true, 'data' => $history]);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        return $this->respond($this->customerService->create($request->validated()), 201);
    }

    public function show(int $id): JsonResponse
    {
        return $this->respond($this->customerService->find($id));
    }

    public function update(UpdateCustomerRequest $request, int $id): JsonResponse
    {
        return $this->respond($this->customerService->update($id, $request->validated()));
    }

    public function destroy(int $id): JsonResponse
    {
        abort_if(! $this->customerService->delete($id), 404, 'Pelanggan tidak ditemukan.');

        return response()->json(['success' => true, 'message' => 'Pelanggan dihapus.']);
    }

    private function respond($customer, int $status = 200): JsonResponse
    {
        abort_if(! $customer, 404, 'Pelanggan tidak ditemukan.');

        return response()->json(['success' => true, 'data' => new CustomerResource($customer)], $status);
    }
}
