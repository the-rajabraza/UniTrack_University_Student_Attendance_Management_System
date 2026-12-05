<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Eloquent implementation of `UserRepositoryInterface`.
 *
 * @extends BaseRepository<User>
 */
final class EloquentUserRepository extends BaseRepository implements UserRepositoryInterface
{
    protected function query(): Builder
    {
        return User::query();
    }

    /**
     * Resolve login identifier:
     * - Contains `@` -> match normalized lowercase `email` (where non-null)
     * - Otherwise    -> match normalized uppercase `roll_number` OR `employee_id`
     */
    public function findByLoginIdentifier(string $identifier): ?User
    {
        $trimmed = trim($identifier);

        if ($trimmed === '') {
            return null;
        }

        if (str_contains($trimmed, '@')) {
            return $this->query()
                ->whereNotNull('email')
                ->where('email', mb_strtolower($trimmed))
                ->first();
        }

        $normalizedCode = mb_strtoupper($trimmed);

        return $this->query()
            ->where(static function (Builder $builder) use ($normalizedCode): void {
                $builder->where('roll_number', $normalizedCode)
                    ->orWhere('employee_id', $normalizedCode);
            })
            ->first();
    }

    public function create(array $attributes): User
    {
        /** @var User $user */
        $user = $this->query()->create($attributes);

        return $user->loadMissing('role');
    }

    public function updateProfile(User $user, array $attributes): User
    {
        $originalEmail = $user->email;

        $user->fill($attributes);

        if ($user->email !== $originalEmail) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user;
    }

    public function recordLastLogin(User $user): void
    {
        $user->forceFill([
            'last_login_at' => now(),
        ])->save();
    }
}
