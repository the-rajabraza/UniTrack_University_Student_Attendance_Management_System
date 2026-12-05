<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Exceptions\DuplicateEnrollmentException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Exceptions\SectionCapacityExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEnrollmentRequest;
use App\Http\Requests\Admin\UpdateEnrollmentStatusRequest;
use App\Models\Enrollment;
use App\Models\Section;
use App\Services\Academic\EnrollmentService;
use Illuminate\Http\RedirectResponse;

/**
 * Thin Administrator controller for single/bulk Student enrollment and status transitions.
 */
final class EnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    public function store(StoreEnrollmentRequest $request, Section $section): RedirectResponse
    {
        $this->authorize('create', Enrollment::class);

        try {
            /** @var list<int> $studentIds */
            $studentIds = array_map('intval', (array) $request->validated('student_ids'));
            $summary = $this->enrollmentService->enrollStudents($section, $studentIds);
        } catch (DuplicateEnrollmentException|SectionCapacityExceededException|InvalidDomainTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $message = $summary['skipped'] > 0
            ? sprintf('Enrolled %d student(s); skipped %d already enrolled.', $summary['enrolled'], $summary['skipped'])
            : sprintf('Enrolled %d student(s) into section %s.', $summary['enrolled'], $section->name);

        return redirect()
            ->route('admin.sections.show', $section)
            ->with('success', $message);
    }

    public function updateStatus(UpdateEnrollmentStatusRequest $request, Section $section, Enrollment $enrollment): RedirectResponse
    {
        $this->authorize('update', $enrollment);

        abort_if($enrollment->section_id !== $section->id, 404);

        try {
            $status = EnrollmentStatus::from((string) $request->validated('status'));
            $this->enrollmentService->updateStatus($enrollment, $status);
        } catch (SectionCapacityExceededException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.sections.show', $section)
            ->with('success', sprintf('Enrollment status updated to %s.', $status->label()));
    }
}
