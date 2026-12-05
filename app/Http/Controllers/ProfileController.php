<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manages self-service profile settings (`name`, optional `email`, and `phone`).
 *
 * Self-account deletion is intentionally omitted to preserve academic attendance
 * and audit trail foreign-key integrity; Administrators deactivate accounts instead.
 */
final class ProfileController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $user?->loadMissing('department');

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->userRepository->updateProfile($user, $request->validated());
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'profile-updated');
    }
}
