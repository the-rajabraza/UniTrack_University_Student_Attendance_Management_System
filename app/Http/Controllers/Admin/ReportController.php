<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\AttendanceReportFilterRequest;
use App\Services\Report\AttendanceReportService;
use App\Services\Report\CsvExportService;
use App\Services\Report\PdfExportService;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thin Administrator controller for university-wide attendance reports,
 * `< 75.00%` shortage watchlists, and formula-safe CSV / DomPDF exports.
 */
final class ReportController extends Controller
{
    public function __construct(
        private readonly AttendanceReportService $reportService,
        private readonly CsvExportService $csvExportService,
        private readonly PdfExportService $pdfExportService,
    ) {}

    public function index(AttendanceReportFilterRequest $request): View
    {
        $report = $this->reportService->getAttendanceSummaryReport($request->toDto(), $request->user());

        return view('reports.index', [
            ...$report,
            'pageTitle' => 'University Attendance Reports',
            'pageSubtitle' => 'Multi-dimensional attendance compliance summary across departments, courses, and date ranges.',
            'indexRoute' => 'admin.reports.index',
            'shortagesRoute' => 'admin.reports.shortages',
            'csvExportRoute' => 'admin.reports.export.csv',
            'pdfExportRoute' => 'admin.reports.export.pdf',
            'showDepartmentFilter' => true,
        ]);
    }

    public function shortages(AttendanceReportFilterRequest $request): View
    {
        $report = $this->reportService->getShortageList($request->toDto(), $request->user());

        return view('reports.shortages', [
            ...$report,
            'pageTitle' => 'Shortage Watchlist (< 75.00%)',
            'pageSubtitle' => 'Active enrollments strictly below the university 75.00% attendance requirement, prioritized lowest first.',
            'indexRoute' => 'admin.reports.index',
            'shortagesRoute' => 'admin.reports.shortages',
            'csvExportRoute' => 'admin.reports.shortages.export.csv',
            'pdfExportRoute' => 'admin.reports.shortages.export.pdf',
            'showDepartmentFilter' => true,
        ]);
    }

    public function exportCsv(AttendanceReportFilterRequest $request): StreamedResponse
    {
        $dataset = $this->reportService->getExportDataset($request->toDto(), $request->user());

        return $this->csvExportService->streamAttendanceReport($dataset['rows'], 'unitrack-university-attendance');
    }

    public function exportPdf(AttendanceReportFilterRequest $request): Response
    {
        $dataset = $this->reportService->getExportDataset($request->toDto(), $request->user());

        return $this->pdfExportService->downloadAttendanceReport(
            rows: $dataset['rows'],
            metrics: $dataset['metrics'],
            filterSummary: $dataset['filterSummary'],
            generatedBy: $request->user(),
            title: 'University Attendance Summary Report',
            filenamePrefix: 'unitrack-university-attendance',
        );
    }

    public function exportShortagesCsv(AttendanceReportFilterRequest $request): StreamedResponse
    {
        $dataset = $this->reportService->getExportDataset($request->toDto()->forShortageWatchlist(), $request->user());

        return $this->csvExportService->streamShortageReport($dataset['rows'], 'unitrack-shortage-watchlist');
    }

    public function exportShortagesPdf(AttendanceReportFilterRequest $request): Response
    {
        $dataset = $this->reportService->getExportDataset($request->toDto()->forShortageWatchlist(), $request->user());

        return $this->pdfExportService->downloadShortageReport(
            rows: $dataset['rows'],
            metrics: $dataset['metrics'],
            filterSummary: $dataset['filterSummary'],
            generatedBy: $request->user(),
            title: 'University Attendance Shortage Watchlist (< 75.00%)',
            filenamePrefix: 'unitrack-shortage-watchlist',
        );
    }
}
