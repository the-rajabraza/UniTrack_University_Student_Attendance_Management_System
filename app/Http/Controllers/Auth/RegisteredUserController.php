<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StudentRegisterRequest;
use App\Repositories\Contracts\DepartmentRepositoryInterface;
use App\Services\Auth\StudentRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Handles public Student self-registration via `StudentRegistrationService`.
 */
final class RegisteredUserController extends Controller
{
    public function __construct(
        private readonly DepartmentRepositoryInterface $departmentRepository,
        private readonly StudentRegistrationService $registrationService,
    ) {}

    /**
     * Display the Student self-registration view populated with active departments.
     */
    public function create(): View
    {
        return view('auth.register', [
            'departments' => $this->departmentRepository->getActiveList(),
        ]);
    }

    /**
     * Register a new Student account (role server-locked to `student`),
     * establish an authenticated session, and redirect to the Student Portal.
     */
    public function store(StudentRegisterRequest $request): RedirectResponse
    {
        $student = $this->registrationService->registerStudent($request->validated());

        Auth::login($student);
        $request->session()->regenerate();

        return redirect()->route('student.dashboard');
    }
}
