# UniTrack System Architecture Blueprint

> **Pattern**: Modular Repository-Based MVC + Service Layer + DTOs + Policies
> **Framework**: Laravel 13 (`^13.0`) on PHP `8.3+`
> **Database**: MySQL `8.4+` (Eloquent ORM)
> **UI**: Server-Rendered Blade Components + Tailwind CSS v4 + Alpine.js + Chart.js

---

## 1. High-Level Request & Layer Lifecycle

Every HTTP request in **UniTrack** travels through strict, unidirectional layers. No layer may bypass its neighbor (for example, Controllers never query Eloquent models directly, and Blade views never trigger database queries).

```mermaid
flowchart LR
    Client["Browser (Mobile / Tablet / Desktop)"]
    Routes["Routes (web.php + role route files)"]
    MW["Middleware Stack (Auth, Active, Role, Throttle, SecurityHeaders)"]
    Req["FormRequest (Sanitize + Validate)"]
    Ctrl["Thin Controller (Authorize via Policy + Delegate)"]
    DTO["Readonly PHP 8.3 DTO"]
    Svc["Service Layer (Business Rules, Transactions, Events)"]
    RepoI["Repository Interface (Contract)"]
    Repo["Eloquent Repository (Eager-Loaded Queries)"]
    Model["Eloquent Model (Casts, Enums, Scopes, Relations)"]
    DB[("MySQL 8.4 Database")]
    View["Blade View + Components + Alpine.js / Chart.js"]

    Client --> Routes --> MW --> Req --> Ctrl
    Ctrl --> DTO --> Svc
    Svc --> RepoI --> Repo --> Model --> DB
    Ctrl --> View --> Client
```

### Layer Responsibilities

| Layer | Owns | Strictly Forbidden From |
| :--- | :--- | :--- |
| **Routes** (`routes/*.php`) | URL mapping, route names, middleware grouping, route model binding | Closures with business logic or DB queries |
| **Middleware** (`app/Http/Middleware/`) | Authentication, active-account check, role verification, HTTP security headers, throttling | Mutating domain data or rendering views |
| **Form Requests** (`app/Http/Requests/`) | Input sanitization (`prepareForValidation()`), strict validation rules, route-level authorization checks | Persisting models or computing business formulas |
| **Thin Controllers** (`app/Http/Controllers/`) | Calling `$this->authorize(...)`, constructing DTOs, invoking a Service, returning a Blade View / Redirect / Streamed Download | Writing `Model::where(...)`, `DB::transaction(...)`, or attendance math |
| **DTOs** (`app/DTOs/`) | Immutable, strictly typed (`final readonly class`) payloads passed between Controllers and Services | Database access or HTTP request reading |
| **Service Layer** (`app/Services/`) | Business logic, `DB::transaction()` boundaries, 24h edit-window enforcement, percentage math, shortage alerts, audit recording | Accessing `request()`, `session()`, or returning `View` / `RedirectResponse` |
| **Repositories** (`app/Repositories/`) | All Eloquent reads/writes, eager loading (`with()`), pagination, query scopes, bulk upserts | Enforcing HTTP auth, flashing sessions, or multi-aggregate orchestration |
| **Eloquent Models** (`app/Models/`) | Table mapping, `$fillable`, `$casts` (PHP 8.3 Enums), relationships, reusable query scopes | Sending emails, reading HTTP requests, or cross-module side effects |
| **Policies & Gates** (`app/Policies/`) | Fine-grained resource authorization (IDOR prevention: e.g., Teacher owns Section, Student owns LeaveRequest) | Mutating models |
| **Events / Notifications** (`app/Events/`, `app/Notifications/`) | Decoupled **Email-only** (`['mail']`) shortage alerts and leave updates sent **only** to users with a non-empty `email` (silently skipped otherwise; no in-app or other channels) | Tightly coupling SMTP failures to database commits or sending non-email notifications |

---

## 2. Modular Directory Blueprint

When Phase 1 scaffolds Laravel 13, the `app/`, `config/`, `resources/`, `routes/`, and `tests/` directories follow this clean, scalable modular layout:

```text
app/
├── DTOs/
│   ├── Attendance/
│   │   ├── BulkAttendanceData.php
│   │   ├── AttendanceRecordInput.php
│   │   ├── AttendanceSummaryData.php
│   │   └── AttendanceUpdateData.php
│   ├── Leave/
│   │   ├── LeaveSubmissionData.php
│   │   └── LeaveDecisionData.php
│   └── Report/
│       └── ReportFilterData.php
├── Enums/
│   ├── AttendanceAuditAction.php        # created, updated, admin_override, leave_synced
│   ├── AttendanceStatus.php             # present, absent, late, leave
│   ├── EnrollmentStatus.php             # active, dropped, completed
│   ├── LeaveRequestStatus.php           # pending, approved, rejected, cancelled
│   ├── SemesterStatus.php               # upcoming, active, archived
│   └── UserRole.php                     # admin, teacher, student
├── Events/
│   ├── AttendanceRecorded.php
│   ├── LeaveRequestDecided.php
│   └── ShortageThresholdBreached.php
├── Exceptions/
│   ├── AttendanceEditWindowExpiredException.php
│   ├── DuplicateEnrollmentException.php
│   └── InvalidDomainTransitionException.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── AdminDashboardController.php
│   │   │   ├── CourseController.php
│   │   │   ├── DepartmentController.php
│   │   │   ├── EnrollmentController.php
│   │   │   ├── ReportController.php
│   │   │   ├── SectionController.php
│   │   │   ├── SemesterController.php
│   │   │   └── UserController.php
│   │   ├── Teacher/
│   │   │   ├── AttendanceController.php
│   │   │   ├── ClassSessionController.php
│   │   │   ├── LeaveReviewController.php
│   │   │   ├── TeacherDashboardController.php
│   │   │   └── TeacherReportController.php
│   │   ├── Student/
│   │   │   ├── StudentAttendanceController.php
│   │   │   ├── StudentDashboardController.php
│   │   │   └── StudentLeaveController.php
│   │   ├── Auth/                        # Breeze controllers (customized for ID/Email login & Student self-reg)
│   │   └── ProfileController.php
│   ├── Middleware/
│   │   ├── EnsureAccountIsActive.php
│   │   ├── EnsureUserHasRole.php
│   │   └── SecurityHeaders.php
│   └── Requests/
│       ├── Admin/                       # User, Department, Semester, Course, Section, Enrollment
│       ├── Auth/                        # Hardened Login & Student Register requests
│       ├── Attendance/                  # StoreSession, BulkMarkAttendance, UpdateAttendance
│       ├── Leave/                       # StoreLeaveRequest, DecideLeaveRequest
│       └── Report/                      # AttendanceReportFilterRequest
├── Listeners/
│   ├── SendShortageAlertNotification.php
│   └── SendLeaveDecisionNotification.php
├── Models/
│   ├── Attendance.php
│   ├── AttendanceAudit.php
│   ├── ClassSession.php
│   ├── Course.php
│   ├── Department.php
│   ├── Enrollment.php
│   ├── LeaveRequest.php
│   ├── Role.php
│   ├── Section.php
│   ├── Semester.php
│   └── User.php
├── Notifications/
│   ├── AttendanceShortageNotification.php    # Email-only when user has email
│   ├── LeaveRequestSubmittedNotification.php # Email-only when teacher has email
│   └── LeaveRequestStatusNotification.php    # Email-only when student has email
├── Policies/
│   ├── AttendancePolicy.php
│   ├── ClassSessionPolicy.php
│   ├── CoursePolicy.php
│   ├── DepartmentPolicy.php
│   ├── EnrollmentPolicy.php
│   ├── LeaveRequestPolicy.php
│   ├── SectionPolicy.php
│   ├── SemesterPolicy.php
│   └── UserPolicy.php
├── Providers/
│   ├── AppServiceProvider.php           # Strict Eloquent mode, Gate definitions, Rate limiters
│   └── RepositoryServiceProvider.php    # Interface -> Concrete Repository container bindings
├── Repositories/
│   ├── Contracts/
│   │   ├── AttendanceAuditRepositoryInterface.php
│   │   ├── AttendanceRepositoryInterface.php
│   │   ├── ClassSessionRepositoryInterface.php
│   │   ├── CourseRepositoryInterface.php
│   │   ├── DepartmentRepositoryInterface.php
│   │   ├── EnrollmentRepositoryInterface.php
│   │   ├── LeaveRequestRepositoryInterface.php
│   │   ├── RoleRepositoryInterface.php
│   │   ├── SectionRepositoryInterface.php
│   │   ├── SemesterRepositoryInterface.php
│   │   └── UserRepositoryInterface.php
│   └── Eloquent/
│       ├── BaseRepository.php           # Shared find/paginate/create/update helpers
│       ├── EloquentAttendanceAuditRepository.php
│       ├── EloquentAttendanceRepository.php
│       ├── EloquentClassSessionRepository.php
│       ├── EloquentCourseRepository.php
│       ├── EloquentDepartmentRepository.php
│       ├── EloquentEnrollmentRepository.php
│       ├── EloquentLeaveRequestRepository.php
│       ├── EloquentRoleRepository.php
│       ├── EloquentSectionRepository.php
│       ├── EloquentSemesterRepository.php
│       └── EloquentUserRepository.php
└── Services/
    ├── Academic/
    │   ├── CourseService.php
    │   ├── DepartmentService.php
    │   ├── EnrollmentService.php
    │   ├── SectionService.php
    │   └── SemesterService.php
    ├── Attendance/
    │   ├── AttendanceCalculationService.php
    │   ├── AttendanceMarkingService.php
    │   ├── ClassSessionService.php
    │   └── ShortageDetectionService.php
    ├── Dashboard/
    │   ├── AdminDashboardService.php
    │   ├── StudentDashboardService.php
    │   └── TeacherDashboardService.php
    ├── Leave/
    │   └── LeaveRequestService.php
    ├── Report/
    │   ├── AttendanceReportService.php
    │   ├── CsvExportService.php
    │   └── PdfExportService.php
    └── User/
        └── UserManagementService.php
```

---

## 3. Repository Binding & Dependency Injection

All repositories are bound as interfaces in `App\Providers\RepositoryServiceProvider` and registered in `bootstrap/providers.php`:

```php
// Conceptual contract binding pattern (implemented in Phase 1.5 & 5.1)
$this->app->bind(AttendanceRepositoryInterface::class, EloquentAttendanceRepository::class);
$this->app->bind(ClassSessionRepositoryInterface::class, EloquentClassSessionRepository::class);
// ...all 11 repository interfaces
```

Why this matters:
- **Unit Testability**: Services (`AttendanceCalculationService`, `AttendanceMarkingService`, `LeaveRequestService`) can be unit-tested in isolation with in-memory fakes or Mockery mocks without touching MySQL.
- **Query Discipline**: Eager loading, indexing assumptions, and query scopes live in one canonical place per aggregate.
- **Scalability**: Swapping query optimizations or adding read-through caching happens inside a single repository implementation without modifying controllers or services.

---

## 4. Route Organization Blueprint

To keep routing clean and auditable, `routes/web.php` delegates role portals to dedicated files:

| Route File | URL Prefix | Route Name Prefix | Middleware |
| :--- | :--- | :--- | :--- |
| `routes/auth.php` | `/` | (Breeze defaults) | `guest` / `auth`, `throttle` |
| `routes/admin.php` | `/admin` | `admin.` | `auth`, `active`, `role:admin` |
| `routes/teacher.php` | `/teacher` | `teacher.` | `auth`, `active`, `role:teacher` |
| `routes/student.php` | `/student` | `student.` | `auth`, `active`, `role:student` |
| `routes/web.php` | `/` | Root redirect + `/dashboard` (role dispatcher) + `/profile` | `auth`, `active` |

The `/dashboard` route dispatches authenticated users automatically to their role portal (`admin.dashboard`, `teacher.dashboard`, or `student.dashboard`), eliminating broken cross-role links.

---

## 5. Key Domain Workflows (Sequence Diagrams)

### 5.1 Bulk Attendance Marking, Audit Trail & Shortage Alert Flow

```mermaid
sequenceDiagram
    actor Teacher
    participant Ctrl as AttendanceController
    participant Req as BulkMarkAttendanceRequest
    participant MarkSvc as AttendanceMarkingService
    participant DB as MySQL Transaction
    participant ShortSvc as ShortageDetectionService
    participant Notify as Mailer (Email-Only if User Has Email)

    Teacher->>Ctrl: POST /teacher/sessions/{session}/attendance
    Ctrl->>Req: Sanitize & validate statuses + enrolled student IDs
    Ctrl->>Ctrl: Authorize ClassSessionPolicy::markAttendance
    Ctrl->>MarkSvc: markSessionAttendance(session, dto, actor)
    MarkSvc->>MarkSvc: Verify 24h edit window (or Admin override)
    MarkSvc->>DB: Begin Transaction
    loop Each Enrolled Student
        MarkSvc->>DB: Upsert attendance record
        MarkSvc->>DB: Insert immutable attendance_audits row
    end
    MarkSvc->>DB: Commit Transaction
    MarkSvc->>ShortSvc: evaluateAffectedStudents(section, studentIds)
    ShortSvc->>ShortSvc: Recalculate % per student
    alt Attendance < 75.00% AND student has email AND cooldown elapsed
        ShortSvc->>Notify: Send AttendanceShortageNotification (Mail only)
    end
    Ctrl-->>Teacher: Redirect with success toast & summary
```

### 5.2 Approved Leave Request Synchronization Flow

```mermaid
sequenceDiagram
    actor Teacher
    participant LeaveSvc as LeaveRequestService
    participant DB as MySQL Transaction
    participant ShortSvc as ShortageDetectionService
    participant Notify as LeaveRequestStatusNotification (Email-Only)

    Teacher->>LeaveSvc: approve(leaveRequest, reviewer, remarks)
    LeaveSvc->>DB: Begin Transaction
    LeaveSvc->>DB: Update leave_requests (status=approved, reviewed_by, reviewed_at)
    LeaveSvc->>DB: Find class_sessions in [from_date..to_date] for section
    loop Each Matching Session
        LeaveSvc->>DB: Upsert attendances (status=leave)
        LeaveSvc->>DB: Insert attendance_audits (action=leave_synced, reason=Leave #ID)
    end
    LeaveSvc->>DB: Commit Transaction
    LeaveSvc->>ShortSvc: Re-evaluate student shortage status
    opt Student has an email address on file
        LeaveSvc->>Notify: Send email decision notification
    end
```

---

## 6. Export Pipeline Architecture

| Export Type | Implementation | Safety & Scalability Controls |
| :--- | :--- | :--- |
| **CSV Export** | `CsvExportService` returning `Symfony\Component\HttpFoundation\StreamedResponse` | Streams rows in chunks (`chunk(500)`) with UTF-8 BOM for Excel compatibility and **neutralizes CSV formula injection** (prefixes cells beginning with `=`, `+`, `-`, `@`, `\t`, `\r` with `'`). |
| **PDF Export** | `PdfExportService` using `barryvdh/laravel-dompdf` (`^3.1`) | Dedicated print-optimized light/crisp academic report Blade views (`resources/views/exports/pdf/*.blade.php`) with UniTrack header, filter metadata, tabular summary, generation timestamp, and page numbering; rate-limited (`throttle:exports`). |

---

## 7. Application Configuration (`config/unitrack.php`)

All business constants are centralized in `config/unitrack.php` (never hardcoded as magic numbers across files):

- `shortage_threshold` (`float`, default `75.00`)
- `teacher_edit_window_hours` (`int`, default `24`)
- `late_counts_as_present` (`bool`, default `true`)
- `approved_leave_counts_as_present` (`bool`, default `true` — excused favorably)
- `pagination.default_per_page` (`int`, default `15`)
- `pagination.max_per_page` (`int`, default `100`)
- `notifications.send_email_alerts` (`bool`, driven by `UNITRACK_EMAIL_ALERTS=true`)
- `notifications.shortage_cooldown_hours` (`int`, default `24` — prevents alert fatigue while attendance remains below threshold)
