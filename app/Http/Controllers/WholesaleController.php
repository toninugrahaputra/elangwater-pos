<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateWholesaleRequest;
use App\Services\WholesaleService;
use Illuminate\Http\JsonResponse;

class WholesaleController extends Controller
{
    public function update(UpdateWholesaleRequest $request, WholesaleService $service): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $service->update($request->validated(), $request->user()->id)]);
    }
}
