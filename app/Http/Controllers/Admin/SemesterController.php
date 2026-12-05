<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\SemesterStatus;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSemesterRequest;
use App\Http\Requests\Admin\UpdateSemesterRequest;
use App\Models\Semester;
use App\Services\Academic\SemesterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Administrator controller for academic Semester calendar CRUD.
 */
final class SemesterController extends Controller
{
    public function __construct(
        private readonly SemesterService $semesterService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Semester::class);

        $filters = [
            'status' => $request->string('status')->trim()->toString() ?: null,
        ];

        return view('admin.semesters.index', [
            'semesters' => $this->semesterService->list($filters),
            'statuses' => SemesterStatus::cases(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Semester::class);

        return view('admin.semesters.create', [
            'statuses' => SemesterStatus::cases(),
        ]);
    }

    public function store(StoreSemesterRequest $request): RedirectResponse
    {
        $this->authorize('create', Semester::class);

        $semester = $this->semesterService->create($request->validated());

        return redirect()
            ->route('admin.semesters.index')
            ->with('success', sprintf('Semester %s (%s) created.', $semester->name, $semester->code));
    }

    public function edit(Semester $semester): View
    {
        $this->authorize('update', $semester);

        return view('admin.semesters.edit', [
            'semester' => $semester,
            'statuses' => SemesterStatus::cases(),
        ]);
    }

    public function update(UpdateSemesterRequest $request, Semester $semester): RedirectResponse
    {
        $this->authorize('update', $semester);

        $updated = $this->semesterService->update($semester, $request->validated());

        return redirect()
            ->route('admin.semesters.index')
            ->with('success', sprintf('Semester %s updated.', $updated->name));
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        $this->authorize('delete', $semester);

        try {
            $name = $semester->name;
            $this->semesterService->delete($semester);
        } catch (InvalidDomainTransitionException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return redirect()
            ->route('admin.semesters.index')
            ->with('success', sprintf('Semester %s deleted.', $name));
    }
}
