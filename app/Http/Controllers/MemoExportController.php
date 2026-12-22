<?php

namespace App\Http\Controllers;

use App\Services\MemoExportService;
use App\Services\MemoFilterService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemoExportController extends Controller
{
    public function __construct(
        private readonly MemoFilterService $filterService,
        private readonly MemoExportService $exportService,
    ) {}

    public function export(Request $request, string $format): BinaryFileResponse
    {
        $filters = $this->filterService->extractFilters($request);

        return $this->exportService->export($filters, $format);
    }
}