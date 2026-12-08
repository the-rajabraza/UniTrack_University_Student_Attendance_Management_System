<?php

declare(strict_types=1);

namespace App\DTOs\Report;

/**
 * Immutable validated filter specification shared across Attendance Reports,
 * Shortage Watchlists, and streamed CSV / PDF export pipelines.
 */
final readonly class ReportFilterData
{
    public const ALLOWED_SORT_COLUMNS = [
        'student_name',
        'roll_number',
        'course_code',
        'percentage',
        'total_sessions',
        'absent_count',
    ];

    public function __construct(
        public ?int $semesterId = null,
        public ?int $departmentId = null,
        public ?int $courseId = null,
        public ?int $sectionId = null,
        public ?int $studentId = null,
        public ?string $dateFrom = null,
        public ?string $dateTo = null,
        public bool $shortageOnly = false,
        public ?string $search = null,
        public string $sortBy = 'percentage',
        public string $sortDirection = 'asc',
    ) {}

    /**
     * Convert active filter fields into query parameters for preserving state on export links.
     *
     * @return array<string, int|string>
     */
    public function toQueryParams(): array
    {
        $params = [
            'semester_id' => $this->semesterId,
            'department_id' => $this->departmentId,
            'course_id' => $this->courseId,
            'section_id' => $this->sectionId,
            'student_id' => $this->studentId,
            'date_from' => $this->dateFrom,
            'date_to' => $this->dateTo,
            'shortage_only' => $this->shortageOnly ? '1' : null,
            'search' => $this->search,
            'sort_by' => $this->sortBy !== 'percentage' ? $this->sortBy : null,
            'sort_dir' => $this->sortDirection !== 'asc' ? $this->sortDirection : null,
        ];

        return array_filter($params, static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    /**
     * Clone this filter while forcing `shortageOnly = true` (used by Shortage Watchlist).
     */
    public function forShortageWatchlist(): self
    {
        return new self(
            semesterId: $this->semesterId,
            departmentId: $this->departmentId,
            courseId: $this->courseId,
            sectionId: $this->sectionId,
            studentId: $this->studentId,
            dateFrom: $this->dateFrom,
            dateTo: $this->dateTo,
            shortageOnly: true,
            search: $this->search,
            sortBy: 'percentage',
            sortDirection: 'asc',
        );
    }
}
