<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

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

    public function paginateFiltered(array $filters = [], ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->query()->with(['role', 'department']);

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('roll_number', 'like', $like)
                    ->orWhere('employee_id', 'like', $like);
            });
        }

        $roleSlug = isset($filters['role']) ? trim((string) $filters['role']) : '';
        if ($roleSlug !== '' && UserRole::tryFrom($roleSlug) !== null) {
            $query->whereHas('role', static function (Builder $roleQuery) use ($roleSlug): void {
                $roleQuery->where('slug', $roleSlug);
            });
        }

        if (! empty($filters['department_id'])) {
            $query->where('department_id', (int) $filters['department_id']);
        }

        $status = $filters['status'] ?? null;
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $query->orderByDesc('created_at')->orderBy('name');

        return $this->paginateQuery($query, $perPage);
    }

    public function create(array $attributes): User
    {
        /** @var User $user */
        $user = $this->query()->create($attributes);

        return $user->loadMissing(['role', 'department']);
    }

    public function update(User $user, array $attributes): User
    {
        $originalEmail = $user->email;

        $user->fill($attributes);

        if ($user->email !== $originalEmail) {
            $user->email_verified_at = null;
        }

        $user->save();

        return $user->loadMissing(['role', 'department']);
    }

    public function updateProfile(User $user, array $attributes): User
    {
        return $this->update($user, $attributes);
    }

    public function recordLastLogin(User $user): void
    {
        $user->forceFill([
            'last_login_at' => now(),
        ])->save();
    }

    public function getActiveTeachers(): Collection
    {
        return $this->query()
            ->with(['department'])
            ->active()
            ->withRole(UserRole::Teacher)
            ->orderBy('name')
            ->get();
    }

    public function findActiveTeacherById(int $id): ?User
    {
        return $this->query()
            ->active()
            ->withRole(UserRole::Teacher)
            ->find($id);
    }

    public function getActiveStudentsNotEnrolledIn(int $sectionId, ?string $search = null): Collection
    {
        $query = $this->query()
            ->with(['department'])
            ->active()
            ->withRole(UserRole::Student)
            ->whereDoesntHave('enrollments', static function (Builder $enrollmentQuery) use ($sectionId): void {
                $enrollmentQuery->where('section_id', $sectionId);
            });

        $trimmed = $search !== null ? trim($search) : '';
        if ($trimmed !== '') {
            $like = '%' . $trimmed . '%';
            $query->where(static function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('roll_number', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        return $query->orderBy('roll_number')->limit(200)->get();
    }

    public function findActiveStudentsByIds(array $studentIds): Collection
    {
        if ($studentIds === []) {
            return new Collection;
        }

        return $this->query()
            ->active()
            ->withRole(UserRole::Student)
            ->whereIn('id', $studentIds)
            ->get();
    }

    public function hasRoleBoundRecords(User $user): bool
    {
        return match ($user->roleEnum()) {
            UserRole::Student => $user->enrollments()->exists()
                || $user->attendances()->exists()
                || $user->leaveRequests()->exists(),
            UserRole::Teacher, UserRole::Admin => $user->taughtSections()->exists()
                || $user->createdClassSessions()->exists()
                || $user->markedAttendances()->exists()
                || $user->reviewedLeaveRequests()->exists()
                || $user->attendanceAuditChanges()->exists(),
            default => false,
        };
    }

    public function countActiveByRole(): array
    {
        $row = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->where('users.is_active', true)
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN roles.slug = 'student' THEN 1 ELSE 0 END), 0) as students_count,
                COALESCE(SUM(CASE WHEN roles.slug = 'teacher' THEN 1 ELSE 0 END), 0) as teachers_count,
                COALESCE(SUM(CASE WHEN roles.slug = 'admin' THEN 1 ELSE 0 END), 0) as admins_count",
            )
            ->first();

        return [
            'students' => (int) ($row->students_count ?? 0),
            'teachers' => (int) ($row->teachers_count ?? 0),
            'admins' => (int) ($row->admins_count ?? 0),
        ];
    }
}
