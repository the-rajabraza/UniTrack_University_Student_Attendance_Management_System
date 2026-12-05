<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\View\Composers\AppShellComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Bootstraps global UniTrack framework invariants, Eloquent strictness,
 * pagination defaults, and HTTP rate limiters.
 */
final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Enforce N+1 lazy-loading protection, mass-assignment strictness, and
        // missing-attribute guards across all non-production environments.
        Model::shouldBeStrict(! $this->app->isProduction());

        Paginator::useTailwind();

        Password::defaults(static function (): Password {
            return Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols();
        });

        $this->configureGates();
        $this->configureRateLimiting();

        View::composer('layouts.app', AppShellComposer::class);
    }

    /**
     * Define coarse-grained RBAC capability Gates across UniTrack portals.
     */
    private function configureGates(): void
    {
        Gate::define('manage-academic-catalog', static fn (User $user): bool => $user->isAdmin());
        Gate::define('override-attendance', static fn (User $user): bool => $user->isAdmin());
        Gate::define('view-university-reports', static fn (User $user): bool => $user->isAdmin());
        Gate::define('mark-attendance', static fn (User $user): bool => $user->isAdmin() || $user->isTeacher());
    }

    /**
     * Register named rate limiters protecting authentication, leave submissions,
     * and heavy CSV/PDF report exports against brute-force or abuse.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = mb_strtolower(trim((string) $request->input('login', '')));

            return Limit::perMinute(5)->by($identifier . '|' . $request->ip());
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perHour(5)->by((string) $request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            return Limit::perHour(5)->by($email . '|' . $request->ip());
        });

        RateLimiter::for('leave-submit', function (Request $request): Limit {
            $actorKey = (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

            return Limit::perHour(10)->by($actorKey);
        });

        RateLimiter::for('exports', function (Request $request): Limit {
            $actorKey = (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());

            return Limit::perMinute(15)->by($actorKey);
        });
    }
}
