<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Provides reusable server-side input sanitization helpers for FormRequests.
 *
 * Invoked inside `prepareForValidation()` to strip ASCII control characters,
 * remove HTML/script tags, normalize whitespace, and enforce canonical casing
 * before validation rules execute. Intentionally preserves invalid character
 * types (such as letters inside numeric fields) so validation rejects them
 * explicitly with HTTP 422 rather than silently coercing corrupt input.
 */
trait SanitizesInput
{
    /**
     * Strip control characters, HTML tags, and excess whitespace from plain text.
     *
     * @param mixed $value          Raw input value.
     * @param bool  $collapseSpaces Collapse internal consecutive horizontal spaces when true.
     */
    protected function sanitizePlainText(mixed $value, bool $collapseSpaces = true): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        // Normalize Windows/Mac line breaks to LF first, then strip control chars except LF.
        $cleaned = str_replace(["\r\n", "\r"], "\n", $value);
        $cleaned = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $cleaned);
        $cleaned = strip_tags($cleaned);

        if ($collapseSpaces) {
            // Collapse horizontal whitespace (spaces/tabs) while keeping intentional newlines intact.
            $cleaned = (string) preg_replace('/[^\S\n]+/u', ' ', $cleaned);
        }

        $cleaned = trim($cleaned);

        return $cleaned === '' ? null : $cleaned;
    }

    /**
     * Normalize an optional or required email input to trimmed lowercase text.
     *
     * @param mixed $value Raw email input value.
     */
    protected function sanitizeEmail(mixed $value): mixed
    {
        $cleaned = $this->sanitizePlainText($value);

        if (! is_string($cleaned)) {
            return $cleaned;
        }

        return mb_strtolower(str_replace(' ', '', $cleaned));
    }

    /**
     * Normalize academic codes (course codes, department codes, roll numbers, employee IDs)
     * to trimmed uppercase text.
     *
     * @param mixed $value Raw code input value.
     */
    protected function sanitizeCode(mixed $value): mixed
    {
        $cleaned = $this->sanitizePlainText($value);

        if (! is_string($cleaned)) {
            return $cleaned;
        }

        return mb_strtoupper($cleaned);
    }

    /**
     * Trim control characters and surrounding whitespace on phone numbers
     * without stripping invalid letters so server regex validation can reject them.
     *
     * @param mixed $value Raw phone input value.
     */
    protected function sanitizePhone(mixed $value): mixed
    {
        $cleaned = $this->sanitizePlainText($value);

        if (! is_string($cleaned)) {
            return $cleaned;
        }

        return str_replace(' ', '', $cleaned);
    }
}
