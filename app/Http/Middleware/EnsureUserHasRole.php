<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces route-level Role-Based Access Control (RBAC) across Admin, Teacher,
 * and Student portal groups (e.g. `role:admin` or `role:admin,teacher`).
 */
final class EnsureUserHasRole
{
    /**
     * Handle an incoming request and abort with HTTP 403 when unauthorized.
     *
     * @param Closure(Request): (Response) $next
     * @param string                       ...$roles Allowed `UserRole` slugs.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(Response::HTTP_FORBIDDEN, 'Authentication is required to access this portal.');
        }

        $allowedRoles = array_values(array_filter(array_map(
            static fn (string $slug): ?UserRole => UserRole::tryFrom(trim($slug)),
            $roles,
        )));

        if ($allowedRoles === [] || ! $user->hasRole(...$allowedRoles)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to access this UniTrack portal.');
        }

        return $next($request);
    }
}
