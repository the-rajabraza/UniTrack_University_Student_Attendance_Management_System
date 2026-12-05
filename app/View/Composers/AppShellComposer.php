<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Repositories\Contracts\SemesterRepositoryInterface;
use App\Support\Navigation\PortalNavigation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Hydrates shared navigation groups and current academic semester metadata
 * for the authenticated App Shell (`layouts.app`) without executing any queries
 * inside Blade templates.
 */
final readonly class AppShellComposer
{
    public function __construct(
        private SemesterRepositoryInterface $semesterRepository,
    ) {}

    /**
     * Bind shell metadata to the rendered layout view.
     */
    public function compose(View $view): void
    {
        $user = Auth::user();

        $view->with([
            'shellUser' => $user,
            'shellRole' => $user?->roleEnum(),
            'navGroups' => PortalNavigation::forRole($user?->roleEnum()),
            'currentSemester' => $this->semesterRepository->getCurrent(),
        ]);
    }
}
