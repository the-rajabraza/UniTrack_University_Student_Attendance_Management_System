<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\AttendanceReportFilterRequest;
use App\Services\Report\AttendanceReportService;
use App\Services\Report\CsvExportService;
use App\Services\Report\PdfExportService;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thin Teacher controller for section-scoped class attendance reports,
 * `< 75.00%` shortage lists, and formula-safe CSV / DomPDF exports.
 */
final class TeacherReportController extends Controller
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
            'pageTitle' => 'Class Attendance Reports',
            'pageSubtitle' => 'Filter attendance standings across your assigned course sections and export print-ready reports.',
            'indexRoute' => 'teacher.reports.index',
            'shortagesRoute' => 'teacher.reports.shortages',
            'csvExportRoute' => 'teacher.reports.export.csv',
            'pdfExportRoute' => 'teacher.reports.export.pdf',
            'showDepartmentFilter' => false,
        ]);
    }

    public function shortages(AttendanceReportFilterRequest $request): View
    {
        $report = $this->reportService->getShortageList($request->toDto(), $request->user());

        return view('reports.shortages', [
            ...$report,
            'pageTitle' => 'My Sections Shortage List (< 75.00%)',
            'pageSubtitle' => 'Students in your assigned sections currently below 75.00%, sorted by lowest standing first.',
            'indexRoute' => 'teacher.reports.index',
            'shortagesRoute' => 'teacher.reports.shortages',
            'csvExportRoute' => 'teacher.reports.shortages.export.csv',
            'pdfExportRoute' => 'teacher.reports.shortages.export.pdf',
            'showDepartmentFilter' => false,
        ]);
    }

    public function exportCsv(AttendanceReportFilterRequest $request): StreamedResponse
    {
        $dataset = $this->reportService->getExportDataset($request->toDto(), $request->user());

        return $this->csvExportService->streamAttendanceReport($dataset['rows'], 'unitrack-class-attendance');
    }

    public function exportPdf(AttendanceReportFilterRequest $request): Response
    {
        $dataset = $this->reportService->getExportDataset($request->toDto(), $request->user());

        return $this->pdfExportService->downloadAttendanceReport(
            rows: $dataset['rows'],
            metrics: $dataset['metrics'],
            filterSummary: $dataset['filterSummary'],
            generatedBy: $request->user(),
            title: 'Instructor Class Attendance Report',
            filenamePrefix: 'unitrack-class-attendance',
        );
    }

    public function exportShortagesCsv(AttendanceReportFilterRequest $request): StreamedResponse
    {
        $dataset = $this->reportService->getExportDataset($request->toDto()->forShortageWatchlist(), $request->user());

        return $this->csvExportService->streamShortageReport($dataset['rows'], 'unitrack-class-shortages');
    }

    public function exportShortagesPdf(AttendanceReportFilterRequest $request): Response
    {
        $dataset = $this->reportService->getExportDataset($request->toDto()->forShortageWatchlist(), $request->user());

        return $this->pdfExportService->downloadShortageReport(
            rows: $dataset['rows'],
            metrics: $dataset['metrics'],
            filterSummary: $dataset['filterSummary'],
            generatedBy: $request->user(),
            title: 'Instructor Section Shortage List (< 75.00%)',
            filenamePrefix: 'unitrack-class-shortages',
        );
    }
}
