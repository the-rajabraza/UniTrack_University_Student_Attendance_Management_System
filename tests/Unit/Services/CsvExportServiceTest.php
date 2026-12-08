<?php

declare(strict_types=1);

use App\Services\Report\CsvExportService;

it('neutralizes spreadsheet formula-injection prefixes across dangerous trigger characters', function (): void {
    expect(CsvExportService::neutralizeCell("=CMD|' /C calc'!A0"))->toBe("'=CMD|' /C calc'!A0")
        ->and(CsvExportService::neutralizeCell('+1+1'))->toBe("'+1+1")
        ->and(CsvExportService::neutralizeCell('-2+3'))->toBe("'-2+3")
        ->and(CsvExportService::neutralizeCell('@SUM(A1:A2)'))->toBe("'@SUM(A1:A2)")
        ->and(CsvExportService::neutralizeCell("\t=1+1"))->toBe("'\t=1+1")
        ->and(CsvExportService::neutralizeCell("\r+10"))->toBe("'\r+10")
        ->and(CsvExportService::neutralizeCell('  =HYPERLINK("http://evil.test")'))->toBe("'  =HYPERLINK(\"http://evil.test\")");
});

it('preserves safe academic codes, names, percentages, and empty values untouched', function (): void {
    expect(CsvExportService::neutralizeCell('CSC-24S-050'))->toBe('CSC-24S-050')
        ->and(CsvExportService::neutralizeCell('SEN-304'))->toBe('SEN-304')
        ->and(CsvExportService::neutralizeCell('Dr. Ayesha Siddiqui'))->toBe('Dr. Ayesha Siddiqui')
        ->and(CsvExportService::neutralizeCell('85.50%'))->toBe('85.50%')
        ->and(CsvExportService::neutralizeCell(42))->toBe('42')
        ->and(CsvExportService::neutralizeCell(''))->toBe('')
        ->and(CsvExportService::neutralizeCell(null))->toBe('');
});

it('streams UTF-8 BOM CSV output with safely quoted commas, newlines, and neutralized cells', function (): void {
    $response = (new CsvExportService)->streamAttendanceReport([
        [
            'roll_number' => 'CSC-24S-050',
            'student_name' => 'Khan, =SUM(A1:A2)',
            'department_code' => 'CSC',
            'semester_name' => 'Fall 2026',
            'course_code' => 'SEN-304',
            'course_title' => "Web Engineering,\nSection A",
            'section_name' => 'BSE-6A',
            'teacher_name' => '+Dr. Ayesha',
            'total' => 4,
            'present' => 3,
            'late' => 0,
            'leave' => 0,
            'absent' => 1,
            'credited_count' => 3,
            'percentage' => 75.0,
            'is_shortage' => false,
            'classes_needed_to_recover' => 0,
        ],
    ]);

    ob_start();
    $response->sendContent();
    $csv = (string) ob_get_clean();

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csv)->toContain('"Khan, =SUM(A1:A2)"')
        ->and($csv)->toContain("'+Dr. Ayesha")
        ->and($csv)->toContain('75.00%');
});
