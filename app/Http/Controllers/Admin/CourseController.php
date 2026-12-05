<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCourseRequest;
use App\Http\Requests\Admin\UpdateCourseRequest;
use App\Models\Course;
use App\Services\Academic\CourseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Administrator controller for university Course catalog CRUD.
 */
final class CourseController extends Controller
{
    public function __construct(
        private readonly CourseService $courseService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Course::class);

        $filters = [
            'search' => $request->string('search')->trim()->toString() ?: null,
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'status' => $request->string('status')->trim()->toString() ?: null,
        ];

        return view('admin.courses.index', [
            'courses' => $this->courseService->list($filters),
            'departments' => $this->courseService->getActiveDepartments(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Course::class);

        return view('admin.courses.create', [
            'departments' => $this->courseService->getActiveDepartments(),
        ]);
    }

    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $this->authorize('create', Course::class);

        $course = $this->courseService->create($request->validated());

        return redirect()
            ->route('admin.courses.index')
            ->with('success', sprintf('Course %s — %s created.', $course->code, $course->title));
    }

    public function edit(Course $course): View
    {
        $this->authorize('update', $course);

        return view('admin.courses.edit', [
            'course' => $course,
            'departments' => $this->courseService->getActiveDepartments(),
        ]);
    }

    public function update(UpdateCourseRequest $request, Course $course): RedirectResponse
    {
        $this->authorize('update', $course);

        $updated = $this->courseService->update($course, $request->validated());

        return redirect()
            ->route('admin.courses.index')
            ->with('success', sprintf('Course %s updated.', $updated->code));
    }

    public function destroy(Course $course): RedirectResponse
    {
        $this->authorize('delete', $course);

        try {
            $code = $course->code;
            $this->courseService->delete($course);
        } catch (InvalidDomainTransitionException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return redirect()
            ->route('admin.courses.index')
            ->with('success', sprintf('Course %s deleted.', $code));
    }
}
