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
