<?php

declare(strict_types=1);

namespace App\Services\Report;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Formula-injection hardened, UTF-8 BOM streamed CSV export pipeline.
 *
 * Neutralizes spreadsheet formula triggers (`=`, `+`, `-`, `@`, `\t`, `\r`)
 * by prefixing affected cells with a single quote (`'`) and flushes output in
 * 500-row chunks to keep server memory flat.
 */
final class CsvExportService
{
    public const CHUNK_SIZE = 500;

    /**
     * Neutralize spreadsheet formula-injection prefixes while preserving safe values.
     */
    public static function neutralizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $stringValue = (string) $value;

        if ($stringValue === '') {
            return '';
        }

        $firstChar = $stringValue[0];
        $trimmedFirstChar = ltrim($stringValue, ' ')[0] ?? '';

        if (
            in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)
            || in_array($trimmedFirstChar, ['=', '+', '-', '@'], true)
        ) {
            return "'" . $stringValue;
        }

        return $stringValue;
    }

    /**
     * Stream a formula-safe CSV download of filtered attendance summaries.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function streamAttendanceReport(array $rows, string $filenamePrefix = 'unitrack-attendance-report'): StreamedResponse
    {
        $headers = [
            'Student ID',
            'Student Name',
            'Department',
            'Semester',
            'Course Code',
            'Course Title',
            'Section',
            'Instructor',
            'Total Sessions',
            'Present',
            'Late',
            'Excused Leave',
            'Absent',
            'Credited',
            'Attendance %',
            'Standing',
            'Classes Needed to Reach 75%',
        ];

        return $this->streamCsv($headers, $rows, $filenamePrefix, static function (array $row): array {
            $standing = match (true) {
                $row['percentage'] === null => 'No Sessions',
                $row['is_shortage'] => 'Shortage (<75%)',
                default => 'Good Standing',
            };

            return [
                $row['roll_number'],
                $row['student_name'],
                $row['department_code'],
                $row['semester_name'],
                $row['course_code'],
                $row['course_title'],
                $row['section_name'],
                $row['teacher_name'] ?? 'Unassigned',
                $row['total'],
                $row['present'],
                $row['late'],
                $row['leave'],
                $row['absent'],
                $row['credited_count'],
                $row['percentage'] !== null ? number_format((float) $row['percentage'], 2) . '%' : 'N/A',
                $standing,
                $row['classes_needed_to_recover'],
            ];
        });
    }

    /**
     * Stream a formula-safe CSV download of the `< 75.00%` Shortage Watchlist.
     *
     * @param list<array<string, mixed>> $rows
     */
    public function streamShortageReport(array $rows, string $filenamePrefix = 'unitrack-shortage-report'): StreamedResponse
    {
        $headers = [
            'Student ID',
            'Student Name',
            'Email Alert Status',
            'Department',
            'Course Code',
            'Section',
            'Instructor',
            'Total Sessions',
            'Credited',
            'Absent',
            'Attendance %',
            'Classes Needed to Reach 75%',
        ];

        return $this->streamCsv($headers, $rows, $filenamePrefix, static function (array $row): array {
            return [
                $row['roll_number'],
                $row['student_name'],
                filled($row['student_email']) ? (string) $row['student_email'] : 'No email added',
                $row['department_code'],
                $row['course_code'],
                $row['section_name'],
                $row['teacher_name'] ?? 'Unassigned',
                $row['total'],
                $row['credited_count'],
                $row['absent'],
                $row['percentage'] !== null ? number_format((float) $row['percentage'], 2) . '%' : 'N/A',
                $row['classes_needed_to_recover'],
            ];
        });
    }

    /**
     * @param list<string>                                $headers
     * @param list<array<string, mixed>>                  $rows
     * @param callable(array<string, mixed>): list<mixed> $mapper
     */
    private function streamCsv(array $headers, array $rows, string $filenamePrefix, callable $mapper): StreamedResponse
    {
        $safePrefix = preg_replace('/[^a-z0-9\-]/i', '-', $filenamePrefix) ?: 'unitrack-report';
        $filename = sprintf('%s-%s.csv', $safePrefix, now()->format('Y-m-d'));

        return new StreamedResponse(static function () use ($headers, $rows, $mapper): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Emit UTF-8 BOM for seamless Microsoft Excel rendering.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map(static fn (string $h): string => self::neutralizeCell($h), $headers));

            foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
                foreach ($chunk as $row) {
                    $mapped = array_map(
                        static fn (mixed $cell): string => self::neutralizeCell($cell),
                        $mapper($row),
                    );
                    fputcsv($handle, $mapped);
                }

                if (function_exists('flush')) {
                    flush();
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $filename),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
