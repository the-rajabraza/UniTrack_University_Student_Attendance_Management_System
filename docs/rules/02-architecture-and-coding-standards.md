# Rule 02: Architecture, Coding Standards, Comments & Linting

> **Standard**: Senior Laravel 13 Engineer Best Practices
> **Formatter / Linter**: Laravel Pint (`./vendor/bin/pint`)

---

## 1. Strict PHP 8.3+ Language Standards

Every `.php` file created in `app/`, `config/`, `database/`, `routes/`, and `tests/` must follow these rules:

1. **Strict Types**: Start every PHP class/file with `declare(strict_types=1);` immediately after `<?php`.
2. **Full Type Declarations**: Declare explicit parameter types, property types, and return types on every method (`void`, `bool`, `int`, `float`, `string`, `?Model`, `LengthAwarePaginator`, `RedirectResponse`, `View`, etc.). Never omit return types.
3. **Constructor Property Promotion & `readonly`**:
   - Use promoted `private readonly` dependencies in Controllers, Services, and Repositories.
   - Use `final readonly class` for all DTOs (`app/DTOs/`).
4. **Backed Enums over Magic Strings**:
   - Never hardcode `'admin'`, `'present'`, `'approved'`, etc. across controllers, services, or views.
   - Always use PHP 8.3 Backed Enums (`UserRole::Admin`, `AttendanceStatus::Present`, `LeaveRequestStatus::Approved`, `AttendanceAuditAction::AdminOverride`) with helper methods like `label()`, `badgeColor()`, and `countsAsAttended()`.
5. **Modern PHP Constructs**:
   - Prefer `match` expressions over `switch`.
   - Use null-safe operator (`?->`) and null-coalescing (`??`) cleanly.
   - Prefer `final class` for Services, DTOs, FormRequests, and Policies unless inheritance is explicitly needed (e.g., `BaseRepository`).

---

## 2. Layered Repository-MVC & Service Layer Rules

### 2.1 Controllers (`app/Http/Controllers/`)
- **Thin by mandate**: Aim for 5–20 lines per action method.
- **Responsibilities**:
  1. Authorize via `$this->authorize(...)` (Policy) or middleware.
  2. Receive a validated `FormRequest` (never raw `$request->all()`).
  3. Build a DTO (for multi-field mutations/filters) and invoke a single injected Service method.
  4. Return a `View`, `RedirectResponse` (with flash toast payload), or `StreamedResponse` / PDF download.
- **Strict Prohibition**: No `Model::query()`, `DB::table()`, `DB::transaction()`, or attendance calculation logic inside any Controller.

### 2.2 Services (`app/Services/`)
- **Own all business rules**: Attendance percentage math, 24-hour edit window validation, shortage detection, leave approval-to-attendance synchronization, enrollment capacity checks, and audit trail writing.
- **Transaction Boundaries**: Wrap every multi-table write inside `DB::transaction(function () { ... })` so partial failures roll back atomically.
- **Dependency Inversion**: Inject **Repository Interfaces** (`App\Repositories\Contracts\*`), never concrete Eloquent Repositories.
- **Domain Exceptions**: Throw expressive custom exceptions (e.g., `AttendanceEditWindowExpiredException`, `DuplicateEnrollmentException`) rather than returning ambiguous `false` or raw strings.

### 2.3 Repositories (`app/Repositories/`)
- **One Contract + One Eloquent Implementation** per domain aggregate (e.g., `SectionRepositoryInterface` -> `EloquentSectionRepository`), bound in `App\Providers\RepositoryServiceProvider`.
- **Eager Loading by Default**: Every list/detail query explicitly specifies `.with([...])` or `.withCount([...])` for the exact relations rendered in views — zero N+1 queries.
- **Allowlisted Sorting & Filtering**: When accepting sort columns/directions from a `ReportFilterData` or search DTO, validate against an explicit `const ALLOWED_SORTS` array before calling `orderBy()`.
- **Pagination Discipline**: Never return unbounded `->get()` on user-facing index tables; always paginate (`paginate($perPage)`), capping `$perPage` via `config('unitrack.pagination.max_per_page')`.

### 2.4 Eloquent Models (`app/Models/`)
- Define explicit `$fillable` arrays on every model. **Never** use `$guarded = []`.
- Use the Laravel 13 `casts(): array` method to cast timestamps, booleans, dates, and Backed Enums cleanly.
- Define strongly typed relationship methods (`BelongsTo`, `HasMany`, `BelongsToMany`) with PHPDoc generics where helpful.
- Keep reusable query filters as clean scopes (`scopeActive`, `scopeForTeacher`, `scopeInDateRange`).
- Protect `AttendanceAudit`: set `public const UPDATED_AT = null;` and throw `LogicException` in `updating` / `deleting` model events to enforce immutability at the ORM level.

---

## 3. Senior-Level Commenting & PHPDoc Standards

The user requires well-commented, readable, maintainable senior-grade code. Follow the **"Explain the Contract & the Why"** discipline:

### 3.1 Mandatory PHPDoc Blocks
Every class, interface, enum, service method, repository method, policy method, and form request must include concise, accurate PHPDoc:

```php
<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\DTOs\Attendance\AttendanceSummaryData;
use App\Models\Section;
use App\Models\User;

/**
 * Calculates per-course attendance metrics, shortage flags, and recovery targets.
 *
 * Centralizes UniTrack's attendance formula so dashboards, reports, alerts, and
 * exports always produce identical percentages without duplicated math.
 */
final readonly class AttendanceCalculationService
{
    /**
     * Compute attendance totals, percentage, and 75% shortage status for a student in a section.
     *
     * Business rule: Present, Late, and approved Leave each count as 100% credited;
     * Absent counts as 0%. Returns null percentage when zero sessions have been marked.
     *
     * @param  int  $presentCount  Sessions marked Present.
     * @param  int  $lateCount     Sessions marked Late (credited at 100%).
     * @param  int  $leaveCount    Sessions with approved/excused Leave (credited at 100%).
     * @param  int  $absentCount   Sessions marked Absent (0% credit).
     * @return AttendanceSummaryData Immutable summary including recovery/buffer class counts.
     */
    public function calculateFromCounts(
        int $presentCount,
        int $lateCount,
        int $leaveCount,
        int $absentCount,
    ): AttendanceSummaryData {
        // ...
    }
}
```

### 3.2 High-Signal Inline Comments
- **DO comment**:
  - Business invariants (e.g., why 0 conducted sessions must NOT trigger a shortage alert).
  - Security guards (e.g., why `role_id` is resolved server-side during Student self-registration).
  - Transaction locks or ordering constraints (e.g., why audit rows are written inside the same transaction as attendance upserts).
  - Non-obvious regex patterns (explain what each group allows/blocks).
  - Alpine.js state machines and Chart.js dark-theme configuration blocks.
  - Blade component prop contracts (`@props([...])` with a top-of-file Blade comment `{{-- ... --}}`).
- **DO NOT write noise comments**:
  - Never narrate obvious syntax like `// Return the view` or `// Set name to $name`.

---

## 4. Naming Conventions

| Artifact | Convention | Example |
| :--- | :--- | :--- |
| Controller | `<Module>Controller` inside role namespace | `App\Http\Controllers\Teacher\AttendanceController` |
| Service | `<Domain>Service` | `App\Services\Attendance\AttendanceMarkingService` |
| Repository Interface | `<Model>RepositoryInterface` | `App\Repositories\Contracts\SectionRepositoryInterface` |
| Eloquent Repository | `Eloquent<Model>Repository` | `App\Repositories\Eloquent\EloquentSectionRepository` |
| Form Request | `<Action><Resource>Request` | `StoreClassSessionRequest`, `BulkMarkAttendanceRequest` |
| DTO | `<Context>Data` | `BulkAttendanceData`, `ReportFilterData` |
| Enum | Singular PascalCase | `AttendanceStatus`, `LeaveRequestStatus`, `UserRole` |
| Policy | `<Model>Policy` | `ClassSessionPolicy`, `LeaveRequestPolicy` |
| Route Name | `<role>.<resource>.<action>` | `admin.courses.store`, `teacher.sessions.attendance.update` |
| Blade Component | Kebab-case inside `components/` | `<x-ui.stat-card>`, `<x-form.numeric-input>`, `<x-ui.status-badge>` |
| Database Table | Plural `snake_case` | `class_sessions`, `attendance_audits`, `leave_requests` |
| Pest Test | `<Target>Test.php` in `tests/Unit` or `tests/Feature` | `AttendanceCalculationServiceTest.php`, `TeacherAttendanceTest.php` |

---

## 5. Laravel Pint Configuration & Linting Rules

Create a root `pint.json` in Phase 1.4 enforcing consistent senior Laravel formatting across the entire codebase:

```json
{
    "preset": "laravel",
    "rules": {
        "declare_strict_types": true,
        "ordered_imports": {
            "sort_algorithm": "alpha"
        },
        "no_unused_imports": true,
        "strict_comparison": true,
        "array_syntax": {
            "syntax": "short"
        },
        "concat_space": {
            "spacing": "one"
        },
        "trailing_comma_in_multiline": {
            "elements": ["arrays", "arguments", "parameters"]
        },
        "phpdoc_align": {
            "align": "vertical"
        },
        "phpdoc_order": true,
        "phpdoc_trim": true,
        "void_return": true
    }
}
```

### Mandatory Pint Workflow
- Format code locally: `./vendor/bin/pint`
- Verify clean status before closing any sub-phase or commit: `./vendor/bin/pint --test`
- Zero Pint issues are allowed to pass a phase exit gate.
