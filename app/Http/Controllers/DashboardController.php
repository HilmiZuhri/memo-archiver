<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $year = (int) $request->integer('year', (int) now()->year);
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->year;
        }

        $data = $this->dashboardService->getSummaryData($year);

        return view('dashboard', $data);
    }
}