<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\AttendanceReportFilterRequest;
use App\Services\Report\AttendanceReportService;
use App\Services\Report\CsvExportService;
use App\Services\Report\PdfExportService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thin Student controller enabling personal attendance CSV and PDF downloads
 * strictly scoped to the authenticated student's own active enrollments.
 */
final class StudentReportController extends Controller
{
    public function __construct(
        private readonly AttendanceReportService $reportService,
        private readonly CsvExportService $csvExportService,
        private readonly PdfExportService $pdfExportService,
    ) {}

    public function exportCsv(AttendanceReportFilterRequest $request): StreamedResponse
    {
        $dataset = $this->reportService->getExportDataset($request->toDto(), $request->user());

        return $this->csvExportService->streamAttendanceReport($dataset['rows'], 'unitrack-my-attendance');
    }

    public function exportPdf(AttendanceReportFilterRequest $request): Response
    {
        $dataset = $this->reportService->getExportDataset($request->toDto(), $request->user());

        return $this->pdfExportService->downloadAttendanceReport(
            rows: $dataset['rows'],
            metrics: $dataset['metrics'],
            filterSummary: $dataset['filterSummary'],
            generatedBy: $request->user(),
            title: 'Personal Academic Attendance Summary',
            filenamePrefix: 'unitrack-my-attendance',
        );
    }
}
