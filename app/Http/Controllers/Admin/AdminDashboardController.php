<?php

namespace App\Http\Controllers\Admin;

use App\Exports\KuekuRevenueWorkbookExport;
use App\Http\Controllers\Controller;
use App\Services\AdminReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly AdminReportService $reportService,
        private readonly KuekuRevenueWorkbookExport $excelExporter,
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

    /**
     * Export the styled 4-sheet QRIS vs Transfer Bank reconciliation workbook (.xlsx).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $payload = $this->reportService->buildDashboardPayload(
            $request->query('month'),
            $request->query('slot_date')
        );

        $selectedMonth = (string) ($payload['summary']['selected_month'] ?? date('Y-m'));
        $filename = "Laporan_Rekonsiliasi_Kueku_{$selectedMonth}.xlsx";

        return response()->streamDownload(function () use ($payload): void {
            $this->excelExporter->writeToOutput($payload);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
