<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\User\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Administrator controller for managing Admin, Teacher, and Student accounts.
 */
final class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $filters = [
            'search' => $request->string('search')->trim()->toString() ?: null,
            'role' => $request->string('role')->trim()->toString() ?: null,
            'department_id' => $request->filled('department_id') ? $request->integer('department_id') : null,
            'status' => $request->string('status')->trim()->toString() ?: null,
        ];

        return view('admin.users.index', [
            'users' => $this->userService->listUsers($filters),
            'departments' => $this->userService->getActiveDepartments(),
            'roles' => UserRole::cases(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'departments' => $this->userService->getActiveDepartments(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = $this->userService->createUser($request->validated());

        return redirect()
            ->route('admin.users.index')
            ->with('success', sprintf('Account created for %s (%s).', $user->name, $user->primaryIdentifier()));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $user->loadMissing(['role', 'department']);

        return view('admin.users.edit', [
            'managedUser' => $user,
            'departments' => $this->userService->getActiveDepartments(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        try {
            $updated = $this->userService->updateUser($user, $request->validated(), $request->user());
        } catch (InvalidDomainTransitionException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', sprintf('Updated %s (%s).', $updated->name, $updated->primaryIdentifier()));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleStatus', $user);

        try {
            $updated = $this->userService->toggleStatus($user, $request->user());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $stateLabel = $updated->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.users.index')
            ->with('success', sprintf('%s has been %s.', $updated->name, $stateLabel));
    }
}
