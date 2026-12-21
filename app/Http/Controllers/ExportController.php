<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportRequest;
use App\Services\ExportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(protected ExportService $exports)
    {
    }

    public function __invoke(ExportRequest $request, string $dataset): StreamedResponse
    {
        return $this->exports->stream($dataset, $request->validated());
    }
}
