# Phase 6: Attendance Engine, Sub-60s Bulk Marking, 24h Edit Window & Audits

> **Goal**: Build UniTrack's core attendance engine — SQL-aggregated attendance calculation, class session scheduling, **sub-60-second mobile-first bulk attendance marking**, strict **24-hour teacher edit window**, mandatory-reason **Admin override**, and an **immutable audit trail** (`attendance_audits`).
> **Prerequisite**: Phase 5 Exit Gate passed.
> **Governing Blueprints**: [database-schema.md](../architecture/database-schema.md), [system-architecture.md](../architecture/system-architecture.md), [03-security-and-validation.md](../rules/03-security-and-validation.md), [04-ui-ux-dark-theme-system.md](../rules/04-ui-ux-dark-theme-system.md)

---

## Sub-Phase 6.1: Attendance Repositories, DTOs & Calculation Service — [DONE]

### Objective
Establish the attendance persistence contracts and single source of truth for attendance percentages, shortage detection flags, and recovery/buffer class math.

### Files to Create
- Repository Interfaces & Implementations (bound in `RepositoryServiceProvider`):
  - `ClassSessionRepositoryInterface` / `EloquentClassSessionRepository`
  - `AttendanceRepositoryInterface` / `EloquentAttendanceRepository` (includes SQL `COUNT / SUM CASE WHEN` grouped summary queries for sections and students — zero PHP-loop N+1 loading!)
  - `AttendanceAuditRepositoryInterface` / `EloquentAttendanceAuditRepository` (append-only `record()` + paginated audit history queries)
- Readonly DTOs (`app/DTOs/Attendance/`):
  - `AttendanceRecordInput.php` (`studentId`, `status`, `remarks`)
  - `BulkAttendanceData.php` (`sessionId`, `records`, `reason`, `ipAddress`)
  - `AttendanceSummaryData.php` (`totalSessions`, `presentCount`, `lateCount`, `leaveCount`, `absentCount`, `creditedCount`, `percentage`, `isShortage`, `classesNeededToRecover`, `safeAbsenceBuffer`)
- Service: `app/Services/Attendance/AttendanceCalculationService.php`
  - Implements the exact formulas locked in [database-schema.md §3](../architecture/database-schema.md):
    - `Present` = 100%, `Late` = 100%, Approved `Leave` = 100% (excused), `Absent` = 0%.
    - `0` total sessions -> `percentage = null`, `isShortage = false`.
    - Shortage threshold from `config('unitrack.shortage_threshold', 75.00)`.
    - Recovery classes $x = \max(0, \lceil 3T - 4C \rceil)$ and safe buffer $b = \max(0, \lfloor (4C - 3T) / 3 \rfloor)$.

### Verification
- Comprehensive Pest unit tests in `tests/Unit/Services/AttendanceCalculationServiceTest.php` covering 0 sessions, 100%, exact 75.00% (safe), 74.99% (shortage), Late & Leave crediting, and recovery/buffer math.

---

## Sub-Phase 6.2: Class Sessions Management (Teacher & Admin) — [DONE]

### Objective
Allow assigned Teachers (and Admins) to create, view, and manage class sessions cleanly for their sections with duplicate-slot and time-range validation.

### Files to Create
- Service: `app/Services/Attendance/ClassSessionService.php`
  - Enforces unique `(section_id, session_date, start_time)`.
  - Validates `session_date` falls within the parent `semester`'s `start_date..end_date` (or warns/rejects out-of-term dates).
  - Pre-checks approved `LeaveRequest` records covering `session_date` so the marking screen can auto-preselect `Leave` for students on approved leave!
- Form Requests (`app/Http/Requests/Attendance/`):
  - `StoreClassSessionRequest.php` (`session_date` `date_format:Y-m-d`, `start_time` `date_format:H:i`, `end_time` `after:start_time`, sanitized `topic` `max:180`)
  - `UpdateClassSessionRequest.php`
- Controllers & Routes:
  - `App\Http\Controllers\Teacher\ClassSessionController` (`routes/teacher.php`: `teacher.sections.index`, `teacher.sections.sessions.*`)
  - Admin read/manage access to all sections' sessions (`routes/admin.php`)
- Dark Responsive Views (`resources/views/teacher/sessions/`):
  - `index.blade.php` (assigned sections list with quick "New Session" & "Mark Today" shortcuts)
  - `show-section.blade.php` (chronological session timeline showing marked status, headcount badges, 24h edit-window countdown pill, or Locked badge)
  - `create.blade.php` (quick session form defaulting to today's date & next clean hour)

### Verification
- Pest feature tests verify:
  - Assigned teacher creates a session cleanly; another teacher receives `403 Forbidden`.
  - Duplicate `(section_id, session_date, start_time)` returns `422`.
  - `end_time <= start_time` returns `422`.

---

## Sub-Phase 6.3: Sub-60-Second Mobile-First Bulk Section Attendance Marking — [DONE]

### Objective
Deliver UniTrack's signature fast, accurate, phone-friendly attendance marking workflow where a Teacher can record an entire 50-student class in under 60 seconds.

### Files to Create
- Form Request: `app/Http/Requests/Attendance/BulkMarkAttendanceRequest.php`
  - Validates `records` array: every `student_id` MUST belong to an `active` enrollment in `$session->section` (blocks injecting arbitrary or unenrolled student IDs!).
  - Every `status` validated against `Rule::enum(AttendanceStatus::class)`.
  - Optional `remarks` sanitized and capped at `255` chars.
  - Mandatory `edit_reason` (`min:5|max:500`) whenever updating an already-marked session or performing an Admin override!
- Service: `app/Services/Attendance/AttendanceMarkingService.php`
  - Runs inside `DB::transaction()`:
    1. Checks `ClassSessionPolicy` / 24h edit window (`isWithinEditWindow()` or `$actor->isAdmin()`). Throws `AttendanceEditWindowExpiredException` if expired for a Teacher.
    2. Upserts every student's attendance record (`marked_by = $actor->id`, `marked_at = now()`).
    3. Sets `$session->marked_at = now()` on initial marking (anchoring the 24-hour edit window cleanly!).
    4. Appends an immutable `AttendanceAudit` row for every newly created record (`created`) and every changed status (`updated` for Teacher within 24h, `admin_override` for Admin overriding post-window/locked session).
    5. Dispatches `AttendanceRecorded` event (consumed by Phase 7's `ShortageDetectionService`!).
- Controller: `app/Http/Controllers/Teacher/AttendanceController.php` (`edit` / `store` bulk roster view)
- Flagship Dark Mobile-First View: `resources/views/teacher/attendance/mark.blade.php`:
  - **Alpine.js State Machine** managing live roster status:
    - Instant **"Mark All Present"** one-tap button (plus "Reset").
    - Live client-side search filter by student name or `roll_number` (zero page reload).
    - Live summary counter pills (`Present`, `Absent`, `Late`, `Leave`, `Unmarked`) updating instantaneously on tap.
    - Students with an approved `LeaveRequest` on `session_date` automatically pre-filled to `Leave` with an informational sky-blue tag (`Approved Leave`).
    - **Touch-First Segmented Controls**: Every student row renders 4 large `>= 44×44px` tap buttons (`P` / `A` / `L` / `LV` on compact screens; full labels on `sm+`) with crisp emerald/rose/amber/sky active states + collapsible per-student remarks field.
    - **Sticky Bottom Action Bar**: Shows edit-window remaining countdown (`Editable for 23h 41m`), unsaved indicator, required reason field (shown automatically when re-editing a marked session), and full-width mobile / crisp desktop **Save Attendance** CTA.

### Verification
- Pest feature tests verify:
  - Marking a 20-student section saves all 20 `attendances` rows + 20 `attendance_audits` (`action = created`) in one transaction and sets `class_sessions.marked_at`.
  - Attempting to submit an unenrolled `student_id` returns `422`.
  - Re-editing 2 students within 24 hours only writes `attendance_audits` (`action = updated`) for the 2 changed students and records `old_status -> new_status` + `reason`.

---

## Sub-Phase 6.4: 24-Hour Edit Window Enforcement, Admin Override & Audit Trail Viewer — [DONE]

### Objective
Enforce strict temporal integrity on attendance records while providing Administrators a transparent override workflow and full audit trail inspection.

### Files to Create
- Admin Attendance Override & Session Lock routes (`routes/admin.php`):
  - `Admin\AttendanceController`: override attendance on any session (even past 24h or locked) requiring a mandatory `reason`, plus `toggleLock` action on `ClassSession`.
  - `Admin\AttendanceAuditController` & `Teacher\AttendanceAuditController`: paginated, filterable audit ledger viewer (filter by section, student, actor, action, date range).
- Views:
  - `resources/views/admin/attendance/override.blade.php` (clear amber/rose "Admin Override Mode — Mandatory Audit Reason" banner)
  - `resources/views/audits/index.blade.php` (shared responsive audit timeline showing timestamp, actor + role pill, student + roll number, `old_status -> new_status` visual diff, action badge, reason, and IP address)
- Student Personal Attendance View (`resources/views/student/attendance/index.blade.php` & `show-section.blade.php`):
  - Displays per-course attendance card with `<x-ui.progress-bar>`, exact `tabular-nums` percentage, `Present / Late / Leave / Absent` breakdown, recovery hint (`Attend next N classes to reach 75%`) when `< 75%`, and date-by-date lecture history!

### Verification
- Pest feature tests (using `Carbon::setTestNow()`):
  - Teacher editing at `23h 59m` succeeds (`302` redirect + audit `updated`).
  - Teacher editing at `24h 01m` is rejected (`403` / `AttendanceEditWindowExpiredException`) and DB remains unchanged!
  - Teacher editing a manually locked session is rejected (`403`).
  - Admin editing at `72h` without `reason` returns `422`; with `reason` succeeds and logs `action = admin_override`.
  - Student viewing own attendance sees exact percentage and history; viewing another student's section/records returns `403`.

---

## Phase 6 Exit Gate

- [x] `AttendanceCalculationService` unit-tested across all edge cases (`0` sessions, `75.00%`, `74.99%`, `Late`, `Leave`, recovery math).
- [x] Class session scheduling + sub-60s mobile-first bulk attendance marking works seamlessly on phones (`360px`) and desktops (`1440px+`).
- [x] 24-hour teacher edit window enforced via time-travel Pest tests; Admin override logs mandatory reason.
- [x] Immutable `attendance_audits` ledger records every create, edit, and override cleanly and renders in the Audit Viewer.
- [x] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
