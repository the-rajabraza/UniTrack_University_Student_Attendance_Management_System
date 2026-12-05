<?php

declare(strict_types=1);

use App\Http\Requests\Concerns\SanitizesInput;

/**
 * Anonymous test harness exposing protected SanitizesInput trait helpers.
 */
function makeInputSanitizer(): object
{
    return new class
    {
        use SanitizesInput;

        public function plain(mixed $value, bool $collapseSpaces = true): mixed
        {
            return $this->sanitizePlainText($value, $collapseSpaces);
        }

        public function email(mixed $value): mixed
        {
            return $this->sanitizeEmail($value);
        }

        public function code(mixed $value): mixed
        {
            return $this->sanitizeCode($value);
        }

        public function phone(mixed $value): mixed
        {
            return $this->sanitizePhone($value);
        }
    };
}

it('strips html tags, control characters, and excess whitespace from plain text', function (): void {
    $sanitizer = makeInputSanitizer();

    $raw = "  \x00\x07Dr.   <b>Ayesha</b> <script>alert(1)</script>  Khan\r\n  ";

    expect($sanitizer->plain($raw))->toBe('Dr. Ayesha alert(1) Khan')
        ->and($sanitizer->plain('   <b></b>   '))->toBeNull()
        ->and($sanitizer->plain(42))->toBe(42);
});

it('preserves multiline line breaks while collapsing horizontal spaces', function (): void {
    $sanitizer = makeInputSanitizer();

    $raw = "Medical   leave\r\nFever   and   rest";

    expect($sanitizer->plain($raw))->toBe("Medical leave\nFever and rest");
});

it('normalizes email addresses to trimmed lowercase strings without spaces', function (): void {
    $sanitizer = makeInputSanitizer();

    expect($sanitizer->email('  STUDENT.One@UniTrack.EDU  '))->toBe('student.one@unitrack.edu')
        ->and($sanitizer->email('   '))->toBeNull();
});

it('normalizes academic codes and roll numbers to trimmed uppercase strings', function (): void {
    $sanitizer = makeInputSanitizer();

    expect($sanitizer->code('  fa24-bse-042 '))->toBe('FA24-BSE-042')
        ->and($sanitizer->code(' sen-304 '))->toBe('SEN-304');
});

it('removes spaces on phone inputs while preserving invalid letters for 422 rejection', function (): void {
    $sanitizer = makeInputSanitizer();

    expect($sanitizer->phone(' +92 300 1234567 '))->toBe('+923001234567')
        ->and($sanitizer->phone('abc-12345'))->toBe('abc-12345');
});
