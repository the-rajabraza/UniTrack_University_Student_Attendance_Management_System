<?php

declare(strict_types=1);

namespace App\Support\Navigation;

use App\Enums\UserRole;
use Illuminate\Support\Facades\Route;

/**
 * Builds role-scoped sidebar navigation groups driven strictly by `UserRole`.
 *
 * Routes introduced in subsequent phases (Phases 5–8) automatically activate
 * as soon as they are registered in `routes/admin.php`, `routes/teacher.php`,
 * or `routes/student.php` — eliminating duplicate nav maintenance.
 */
final class PortalNavigation
{
    /**
     * Resolve grouped navigation entries for a given user role.
     *
     * @return list<array{
     *     heading: string,
     *     items: list<array{
     *         label: string,
     *         route: string,
     *         icon: string,
     *         available: bool,
     *         active: bool,
     *         href: string|null
     *     }>
     * }>
     */
    public static function forRole(?UserRole $role): array
    {
        $rawGroups = match ($role) {
            UserRole::Admin => self::adminGroups(),
            UserRole::Teacher => self::teacherGroups(),
            UserRole::Student => self::studentGroups(),
            default => [],
        };

        $resolved = [];

        foreach ($rawGroups as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                $available = Route::has($item['route']);
                $active = $available && request()->routeIs($item['active_patterns']);

                $items[] = [
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'icon' => $item['icon'],
                    'available' => $available,
                    'active' => $active,
                    'href' => $available ? route($item['route']) : null,
                ];
            }

            $resolved[] = [
                'heading' => $group['heading'],
                'items' => $items,
            ];
        }

        return $resolved;
    }

    /**
     * @return list<array{heading: string, items: list<array{label: string, route: string, active_patterns: list<string>, icon: string}>}>
     */
    private static function adminGroups(): array
    {
        return [
            [
                'heading' => 'Overview',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active_patterns' => ['admin.dashboard'], 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Academic Setup',
                'items' => [
                    ['label' => 'Users', 'route' => 'admin.users.index', 'active_patterns' => ['admin.users.*'], 'icon' => 'users'],
                    ['label' => 'Departments', 'route' => 'admin.departments.index', 'active_patterns' => ['admin.departments.*'], 'icon' => 'building'],
                    ['label' => 'Semesters', 'route' => 'admin.semesters.index', 'active_patterns' => ['admin.semesters.*'], 'icon' => 'calendar'],
                    ['label' => 'Courses', 'route' => 'admin.courses.index', 'active_patterns' => ['admin.courses.*'], 'icon' => 'book'],
                    ['label' => 'Sections', 'route' => 'admin.sections.index', 'active_patterns' => ['admin.sections.*', 'admin.enrollments.*', 'admin.sessions.*'], 'icon' => 'layers'],
                ],
            ],
            [
                'heading' => 'Attendance & Audits',
                'items' => [
                    ['label' => 'Attendance Audits', 'route' => 'admin.audits.index', 'active_patterns' => ['admin.audits.*'], 'icon' => 'shield'],
                    ['label' => 'Leave Requests', 'route' => 'admin.leaves.index', 'active_patterns' => ['admin.leaves.*'], 'icon' => 'document'],
                ],
            ],
            [
                'heading' => 'Reports & Account',
                'items' => [
                    ['label' => 'Attendance Reports', 'route' => 'admin.reports.index', 'active_patterns' => ['admin.reports.index'], 'icon' => 'chart'],
                    ['label' => 'Shortage Watchlist', 'route' => 'admin.reports.shortages', 'active_patterns' => ['admin.reports.shortages'], 'icon' => 'alert'],
                    ['label' => 'Profile Settings', 'route' => 'profile.edit', 'active_patterns' => ['profile.*'], 'icon' => 'user'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{heading: string, items: list<array{label: string, route: string, active_patterns: list<string>, icon: string}>}>
     */
    private static function teacherGroups(): array
    {
        return [
            [
                'heading' => 'Overview',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'teacher.dashboard', 'active_patterns' => ['teacher.dashboard'], 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'Teaching & Attendance',
                'items' => [
                    ['label' => 'My Sections', 'route' => 'teacher.sections.index', 'active_patterns' => ['teacher.sections.*', 'teacher.sessions.*'], 'icon' => 'layers'],
                    ['label' => 'Leave Review Queue', 'route' => 'teacher.leaves.index', 'active_patterns' => ['teacher.leaves.*'], 'icon' => 'document'],
                    ['label' => 'Audit History', 'route' => 'teacher.audits.index', 'active_patterns' => ['teacher.audits.*'], 'icon' => 'shield'],
                ],
            ],
            [
                'heading' => 'Reports & Account',
                'items' => [
                    ['label' => 'Class Reports', 'route' => 'teacher.reports.index', 'active_patterns' => ['teacher.reports.index'], 'icon' => 'chart'],
                    ['label' => 'Shortage List (<75%)', 'route' => 'teacher.reports.shortages', 'active_patterns' => ['teacher.reports.shortages'], 'icon' => 'alert'],
                    ['label' => 'Profile Settings', 'route' => 'profile.edit', 'active_patterns' => ['profile.*'], 'icon' => 'user'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{heading: string, items: list<array{label: string, route: string, active_patterns: list<string>, icon: string}>}>
     */
    private static function studentGroups(): array
    {
        return [
            [
                'heading' => 'Overview',
                'items' => [
                    ['label' => 'Dashboard', 'route' => 'student.dashboard', 'active_patterns' => ['student.dashboard'], 'icon' => 'home'],
                ],
            ],
            [
                'heading' => 'My Academics',
                'items' => [
                    ['label' => 'My Attendance', 'route' => 'student.attendance.index', 'active_patterns' => ['student.attendance.*'], 'icon' => 'check'],
                    ['label' => 'Leave Requests', 'route' => 'student.leaves.index', 'active_patterns' => ['student.leaves.*'], 'icon' => 'document'],
                ],
            ],
            [
                'heading' => 'Account',
                'items' => [
                    ['label' => 'Profile Settings', 'route' => 'profile.edit', 'active_patterns' => ['profile.*'], 'icon' => 'user'],
                ],
            ],
        ];
    }
}
