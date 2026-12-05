<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Eloquent model representing an Administrator, Teacher, or Student in UniTrack.
 *
 * `email` is optional (`null` allowed); Email-only notifications are dispatched
 * strictly when `hasNotificationEmail()` returns true.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Canonical Student ID (`roll_number`) pattern, e.g. `CSC-24S-050`:
     * 3 uppercase letters + `-` + 3-char letter/digit batch (`24S` or `S24`) + `-` + 3 digits.
     */
    public const STUDENT_ID_REGEX = '/^[A-Z]{3}-(?:[0-9]{2}[A-Z]|[A-Z][0-9]{2})-[0-9]{3}$/';

    /**
     * Attributes permitted for repository-controlled mass assignment.
     *
     * Security invariant: public registration and profile FormRequests NEVER
     * include `role_id`, `is_active`, or `last_login_at` in validated payloads;
     * those fields are assigned exclusively inside server-side Services.
     *
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'department_id',
        'name',
        'email',
        'roll_number',
        'employee_id',
        'phone',
        'password',
        'is_active',
        'last_login_at',
    ];

    /**
     * Always eager-load the tiny 3-row `role` relation so RBAC middleware, Gates,
     * and Policies never trigger strict lazy-loading violations.
     *
     * @var list<string>
     */
    protected $with = ['role'];

    /**
     * Attributes hidden from array / JSON serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Primary RBAC role assigned to this user.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Primary academic department affiliation (nullable for system admins).
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Course sections assigned to this user as a Teacher.
     *
     * @return HasMany<Section, $this>
     */
    public function taughtSections(): HasMany
    {
        return $this->hasMany(Section::class, 'teacher_id');
    }

    /**
     * Enrollment records belonging to this user as a Student.
     *
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    /**
     * Course sections in which this Student holds an enrollment record.
     *
     * @return BelongsToMany<Section, $this>
     */
    public function enrolledSections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'enrollments', 'student_id', 'section_id')
            ->withPivot(['id', 'status', 'enrolled_at', 'last_shortage_notified_at'])
            ->withTimestamps();
    }

    /**
     * Attendance rows recorded for this Student across class sessions.
     *
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    /**
     * Attendance rows marked or updated by this Teacher/Admin.
     *
     * @return HasMany<Attendance, $this>
     */
    public function markedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'marked_by');
    }

    /**
     * Class sessions created by this Teacher/Admin.
     *
     * @return HasMany<ClassSession, $this>
     */
    public function createdClassSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class, 'created_by');
    }

    /**
     * Leave requests submitted by this Student.
     *
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'student_id');
    }

    /**
     * Leave requests reviewed by this Teacher/Admin.
     *
     * @return HasMany<LeaveRequest, $this>
     */
    public function reviewedLeaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'reviewed_by');
    }

    /**
     * Audit trail entries authored by this user.
     *
     * @return HasMany<AttendanceAudit, $this>
     */
    public function attendanceAuditChanges(): HasMany
    {
        return $this->hasMany(AttendanceAudit::class, 'changed_by');
    }

    /**
     * Resolve the user's role slug (`admin`, `teacher`, or `student`).
     */
    public function roleSlug(): ?string
    {
        return $this->role?->slug;
    }

    /**
     * Resolve the backed `UserRole` enum for this user.
     */
    public function roleEnum(): ?UserRole
    {
        $slug = $this->roleSlug();

        return $slug !== null ? UserRole::tryFrom($slug) : null;
    }

    /**
     * Determine whether the user holds any of the given roles.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        $current = $this->roleEnum();

        return $current !== null && in_array($current, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isTeacher(): bool
    {
        return $this->hasRole(UserRole::Teacher);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(UserRole::Student);
    }

    /**
     * Determine whether this user has added an email address eligible to receive
     * UniTrack's Email-only notifications.
     */
    public function hasNotificationEmail(): bool
    {
        return filled($this->email);
    }

    /**
     * Canonical university identifier (`roll_number` for students, `employee_id` for staff).
     */
    public function primaryIdentifier(): string
    {
        return $this->roll_number ?? $this->employee_id ?? $this->email ?? (string) $this->getKey();
    }

    /**
     * Scope query to active user accounts only.
     *
     * @param  Builder<self> $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query to users assigned a specific `UserRole`.
     *
     * @param  Builder<self> $query
     * @return Builder<self>
     */
    public function scopeWithRole(Builder $query, UserRole $role): Builder
    {
        return $query->whereHas('role', static function (Builder $roleQuery) use ($role): void {
            $roleQuery->where('slug', $role->value);
        });
    }
}
