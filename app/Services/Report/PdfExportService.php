<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/**
 * Generates crisp, print-optimized academic PDF reports via `barryvdh/laravel-dompdf`.
 */
final class PdfExportService
{
    /**
     * Render and download the Attendance Summary PDF report in landscape A4 format.
     *
     * @param list<array<string, mixed>>                                                                               $rows
     * @param array{total_records: int, shortage_count: int, good_standing_count: int, average_percentage: float|null} $metrics
     */
    public function downloadAttendanceReport(
        array $rows,
        array $metrics,
        string $filterSummary,
        User $generatedBy,
        string $title = 'University Attendance Summary Report',
        string $filenamePrefix = 'unitrack-attendance-report',
    ): Response {
        $pdf = Pdf::loadView('exports.pdf.attendance-report', [
            'title' => $title,
            'rows' => $rows,
            'metrics' => $metrics,
            'filterSummary' => $filterSummary,
            'generatedBy' => $generatedBy,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'threshold' => (float) config('unitrack.shortage_threshold', 75.00),
        ])->setPaper('a4', 'landscape');

        $filename = sprintf('%s-%s.pdf', $filenamePrefix, now()->format('Y-m-d'));

        return $pdf->download($filename);
    }

    /**
     * Render and download the `< 75.00%` Shortage Watchlist PDF report in landscape A4 format.
     *
     * @param list<array<string, mixed>>                                                                               $rows
     * @param array{total_records: int, shortage_count: int, good_standing_count: int, average_percentage: float|null} $metrics
     */
    public function downloadShortageReport(
        array $rows,
        array $metrics,
        string $filterSummary,
        User $generatedBy,
        string $title = 'Attendance Shortage Watchlist (< 75.00%)',
        string $filenamePrefix = 'unitrack-shortage-report',
    ): Response {
        $pdf = Pdf::loadView('exports.pdf.shortage-report', [
            'title' => $title,
            'rows' => $rows,
            'metrics' => $metrics,
            'filterSummary' => $filterSummary,
            'generatedBy' => $generatedBy,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
            'threshold' => (float) config('unitrack.shortage_threshold', 75.00),
        ])->setPaper('a4', 'landscape');

        $filename = sprintf('%s-%s.pdf', $filenamePrefix, now()->format('Y-m-d'));

        return $pdf->download($filename);
    }
}
