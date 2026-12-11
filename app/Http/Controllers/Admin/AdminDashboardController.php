<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly AdminReportService $reportService,
    ) {}

    /**
     * Render the structured admin dashboard view hydrated with live MySQL data.
     */
    public function index(Request $request): View
    {
        $payload = $this->reportService->buildDashboardPayload(
            $request->query('month'),
            $request->query('slot_date')
        );

        return view('admin.dashboard', [
            'initialPayload' => $payload,
        ]);
    }

    /**
     * Return fresh dashboard metrics, slot grid, orders, products, promos, and reports.
     */
    public function data(Request $request): JsonResponse
    {
        $payload = $this->reportService->buildDashboardPayload(
            $request->query('month'),
            $request->query('slot_date')
        );

        return response()
            ->json($payload)
            ->header('Cache-Control', 'no-store');
    }
}
