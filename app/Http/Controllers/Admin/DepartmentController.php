<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Models\Department;
use App\Services\Academic\DepartmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Administrator controller for academic Department CRUD.
 */
final class DepartmentController extends Controller
{
    public function __construct(
        private readonly DepartmentService $departmentService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Department::class);

        $filters = [
            'search' => $request->string('search')->trim()->toString() ?: null,
            'status' => $request->string('status')->trim()->toString() ?: null,
        ];

        return view('admin.departments.index', [
            'departments' => $this->departmentService->list($filters),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Department::class);

        return view('admin.departments.create');
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Department::class);

        $department = $this->departmentService->create($request->validated());

        return redirect()
            ->route('admin.departments.index')
            ->with('success', sprintf('Department %s — %s created.', $department->code, $department->name));
    }

    public function edit(Department $department): View
    {
        $this->authorize('update', $department);

        return view('admin.departments.edit', [
            'department' => $department,
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        $updated = $this->departmentService->update($department, $request->validated());

        return redirect()
            ->route('admin.departments.index')
            ->with('success', sprintf('Department %s updated.', $updated->code));
    }

    public function destroy(Department $department): RedirectResponse
    {
        $this->authorize('delete', $department);

        try {
            $code = $department->code;
            $this->departmentService->delete($department);
        } catch (InvalidDomainTransitionException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return redirect()
            ->route('admin.departments.index')
            ->with('success', sprintf('Department %s deleted.', $code));
    }
}
