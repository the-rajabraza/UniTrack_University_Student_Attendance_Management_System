<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSectionRequest;
use App\Http\Requests\Admin\UpdateSectionRequest;
use App\Models\Section;
use App\Services\Academic\EnrollmentService;
use App\Services\Academic\SectionService;
use App\Services\Attendance\ClassSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Administrator controller for semester Sections and Section Roster Command Views.
 */
final class SectionController extends Controller
{
    public function __construct(
        private readonly SectionService $sectionService,
        private readonly EnrollmentService $enrollmentService,
        private readonly ClassSessionService $classSessionService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Section::class);

        $filters = [
            'search' => $request->string('search')->trim()->toString() ?: null,
            'semester_id' => $request->filled('semester_id') ? $request->integer('semester_id') : null,
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'teacher_id' => $request->filled('teacher_id') ? $request->integer('teacher_id') : null,
            'status' => $request->string('status')->trim()->toString() ?: null,
        ];

        $catalogs = $this->sectionService->getFormCatalogs();

        return view('admin.sections.index', [
            'sections' => $this->sectionService->list($filters),
            'semesters' => $catalogs['semesters'],
            'departments' => $catalogs['departments'],
            'teachers' => $catalogs['teachers'],
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Section::class);

        return view('admin.sections.create', $this->sectionService->getFormCatalogs());
    }

    public function store(StoreSectionRequest $request): RedirectResponse
    {
        $this->authorize('create', Section::class);

        try {
            $section = $this->sectionService->create($request->validated());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.sections.show', $section)
            ->with('success', sprintf('Section %s (%s) created. You can now enroll students.', $section->name, $section->course->code));
    }

    public function show(Section $section): View
    {
        $this->authorize('view', $section);

        $section = $this->sectionService->loadDetail($section);

        return view('admin.sections.show', [
            'section' => $section,
            'roster' => $this->enrollmentService->getRoster($section),
            'availableStudents' => $this->enrollmentService->getAvailableStudents($section),
            'enrollmentStatuses' => EnrollmentStatus::cases(),
            'sessions' => $this->classSessionService->getTimelineForSection($section->id),
        ]);
    }

    public function edit(Section $section): View
    {
        $this->authorize('update', $section);

        $section = $this->sectionService->loadDetail($section);

        return view('admin.sections.edit', [
            'section' => $section,
            ...$this->sectionService->getFormCatalogs(),
        ]);
    }

    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $this->authorize('update', $section);

        try {
            $updated = $this->sectionService->update($section, $request->validated());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.sections.index')
            ->with('success', sprintf('Section %s updated.', $updated->name));
    }

    public function destroy(Section $section): RedirectResponse
    {
        $this->authorize('delete', $section);

        try {
            $name = $section->name;
            $this->sectionService->delete($section);
        } catch (InvalidDomainTransitionException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return redirect()
            ->route('admin.sections.index')
            ->with('success', sprintf('Section %s deleted.', $name));
    }
}
