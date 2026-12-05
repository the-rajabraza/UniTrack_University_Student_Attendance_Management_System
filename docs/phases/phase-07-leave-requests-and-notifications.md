# Phase 7: Leave Request Workflow, Attendance Sync & Shortage Notifications

> **Goal**: Implement the complete Student leave request submission lifecycle, Teacher approve/reject review queue with **automatic transactional synchronization into `attendances` + `attendance_audits`**, and real-time **<75% attendance shortage alerts** (in-app notifications + optional email).
> **Prerequisite**: Phase 6 Exit Gate passed.
> **Governing Blueprints**: [system-architecture.md §5.2](../architecture/system-architecture.md), [database-schema.md](../architecture/database-schema.md), [03-security-and-validation.md](../rules/03-security-and-validation.md)

---

## Sub-Phase 7.1: Leave Request Repository, DTOs & Student Submission Flow

### Objective
Allow Students to submit, track, and cancel pending leave requests strictly for their actively enrolled sections, with overlap and date-range safeguards.

### Files to Create
- Repository Contract & Implementation (bound in `RepositoryServiceProvider`):
  - `LeaveRequestRepositoryInterface` / `EloquentLeaveRequestRepository` (student history, teacher pending/reviewed queue, overlap query checking overlapping `pending`/`approved` dates for same `(student_id, section_id)`)
- Readonly DTOs (`app/DTOs/Leave/`):
  - `LeaveSubmissionData.php` (`studentId`, `sectionId`, `fromDate`, `toDate`, `reason`)
  - `LeaveDecisionData.php` (`decision`, `reviewerId`, `remarks`, `ipAddress`)
- Form Request: `app/Http/Requests/Leave/StoreLeaveRequest.php` (uses `SanitizesInput`):
  - `section_id`: integer, student MUST hold an `active` enrollment in that section!
  - `from_date`: `required|date_format:Y-m-d` (bounded sensibly within current semester or reasonable past/future window, e.g., up to 7 days back for medical excuses and up to 60 days ahead).
  - `to_date`: `required|date_format:Y-m-d|after_or_equal:from_date` (max span e.g. `14` days per single request to prevent abusive full-semester spans).
  - `reason`: `required|string|min:10|max:1000` (HTML stripped, plain text).
- Service: `app/Services/Leave/LeaveRequestService.php`:
  - `submit(LeaveSubmissionData)`: rejects overlapping pending/approved leave requests for the same section; persists `pending` leave; notifies the section's assigned Teacher!
  - `cancel(LeaveRequest, User)`: authorizes owner + ensures status is still `pending`, transitions to `cancelled`.
- Controller & Views:
  - `App\Http\Controllers\Student\StudentLeaveController` (`routes/student.php`, rate-limited `throttle:leave-submit`)
  - `resources/views/student/leaves/index.blade.php` & `create.blade.php` (clear status badges, date-range picker with Alpine dynamic `min` on `to_date`, live character counter `0 / 1000`, cancel confirmation modal).

### Verification
- Pest feature tests verify:
  - Student submits valid leave for enrolled section -> saved as `pending` + Teacher notified.
  - Submitting leave for a section the student is NOT enrolled in returns `422` / `403`.
  - Submitting overlapping dates or `to_date < from_date` or `< 10` char reason returns `422`.
  - Student can cancel a `pending` request, cannot cancel an already `approved`/`rejected` request, and cannot cancel another student's request (`403`).

---

## Sub-Phase 7.2: Teacher Leave Review Queue & Automatic Attendance Sync

### Objective
Enable assigned Teachers (and Admins) to review pending leave requests and, upon approval, atomically reflect the approved leave in matching class sessions' attendance records with full audit history.

### Files to Create / Update
- Form Request: `app/Http/Requests/Leave/DecideLeaveRequest.php`:
  - `decision`: `required|in:approved,rejected`
  - `review_remarks`: required (`min:5|max:500`) when rejecting; optional (`max:500`) when approving; sanitized.
- Service Methods in `LeaveRequestService`:
  - `decide(LeaveRequest $leave, LeaveDecisionData $data)` inside `DB::transaction()`:
    1. Rejects non-pending leave requests (`InvalidDomainTransitionException`) to prevent double-processing race conditions (uses `lockForUpdate()`).
    2. Updates `leave_requests` (`status`, `reviewed_by`, `reviewed_at`, `review_remarks`).
    3. **If `approved`**:
       - Queries all `class_sessions` for `$leave->section_id` where `session_date BETWEEN from_date AND to_date`.
       - For each existing session: upserts `attendances` row for `$leave->student_id` to `AttendanceStatus::Leave` (`marked_by = reviewerId`, `remarks = "Approved Leave #{$leave->id}"`).
       - Appends an immutable `attendance_audits` row (`action = AttendanceAuditAction::LeaveSynced`, `old_status`, `new_status = leave`, `reason = "Approved Leave Request #{$leave->id}"`, `ip_address`).
       - Re-evaluates shortage status via `ShortageDetectionService` (attendance percentage may recover above 75%!).
       - *(Note: Future class sessions created later in `[from_date..to_date]` are also auto-prefilled with `Leave` by Phase 6.2/6.3!)*
    4. Dispatches `LeaveRequestDecided` event -> sends `LeaveRequestStatusNotification` (DB + optional Mail) to the Student.
- Controller & Views:
  - `App\Http\Controllers\Teacher\LeaveReviewController` (`routes/teacher.php`) + Admin review access (`routes/admin.php`)
  - `resources/views/teacher/leaves/index.blade.php` (tabs for `Pending`, `Approved`, `Rejected`; displays student's current attendance `%` right beside the leave request so the teacher makes an informed decision! Approve & Reject modals with remarks).

### Verification
- Pest feature tests verify:
  - Approving a leave covering 2 existing sessions where the student was `absent` updates both `attendances` rows to `leave`, creates 2 `attendance_audits` rows with `action = leave_synced`, recalculates student attendance upward, and notifies the student!
  - Rejecting a leave requires `review_remarks`, leaves `attendances` completely untouched, and notifies the student.
  - Teacher B attempting to review a leave for Teacher A's section gets `403 Forbidden`.
  - Attempting to re-approve an already rejected leave fails cleanly.

---

## Sub-Phase 7.3: Real-Time <75% Shortage Detection & Multi-Channel Notifications

### Objective
Automatically detect when any student's attendance in an active section drops below the `75.00%` threshold and deliver timely in-app + optional email alerts without notification spam.

### Files to Create
- Service: `app/Services/Attendance/ShortageDetectionService.php`:
  - `evaluateForSectionStudents(Section $section, array $studentIds)`:
    1. Fetches bulk attendance summaries for affected students via `AttendanceRepositoryInterface` (single grouped SQL query!).
    2. For each student where `$summary->totalSessions > 0 && $summary->isShortage`:
       - Checks `$enrollment->last_shortage_notified_at` against `config('unitrack.notifications.shortage_cooldown_hours', 24)`.
       - If never notified OR cooldown elapsed: dispatches `AttendanceShortageNotification` to the student and updates `$enrollment->last_shortage_notified_at = now()`.
    3. If a student recovers back to `>= 75.00%`, clears `last_shortage_notified_at = null` so if they ever drop below 75% again later in the semester, they immediately receive a fresh alert!
- Events & Listeners:
  - `App\Events\AttendanceRecorded` -> `EvaluateAttendanceShortages` listener
  - `App\Events\LeaveRequestDecided` -> `SendLeaveDecisionNotification` listener
- Notifications (`app/Notifications/`):
  - `AttendanceShortageNotification.php`:
    - Channels: `['database']` + `'mail'` when `config('unitrack.notifications.send_email_alerts')` is true.
    - Database payload: `type: 'shortage_alert'`, `title`, `message`, `section_id`, `course_code`, `course_title`, `percentage`, `threshold`, `classes_needed_to_recover`, `action_url`.
    - Clean dark-friendly / crisp HTML email template via Laravel `MailMessage` showing exact percentage, threshold, and recovery classes needed.
  - `LeaveRequestSubmittedNotification.php` (to Teacher)
  - `LeaveRequestStatusNotification.php` (to Student — approved/rejected + reviewer remarks)

### Verification
- Pest feature tests (`Notification::fake()`):
  - Marking a student `absent` causing attendance to drop from `80%` to `66.67%` triggers `AttendanceShortageNotification` with accurate percentage and `classes_needed_to_recover`.
  - Marking a second edit 10 minutes later while still below `75%` respects the 24h cooldown (no duplicate spam!).
  - After recovering `>= 75%` and dropping below `75%` again later, a fresh notification IS dispatched.
  - Zero-session students never trigger shortage alerts.

---

## Sub-Phase 7.4: Notification Center & Unread Bell UI

### Objective
Provide every logged-in user (Admin, Teacher, Student) a sleek dark notification center and live header bell dropdown with read/unread tracking.

### Files to Create
- Controller: `App\Http\Controllers\NotificationController.php` (`routes/web.php` under `auth, active`):
  - `index`: paginated notification history (filter: `All` | `Unread`)
  - `markAsRead(string $id)`: strictly scoped to `$request->user()->notifications()->findOrFail($id)` (prevents marking another user's notification!)
  - `markAllAsRead`: marks all unread notifications for the authenticated user as read
- UI Components & Views:
  - Update `resources/views/layouts/partials/topbar.blade.php`: bell icon with glowing cobalt/rose unread count badge + Alpine dropdown showing the 5 latest notifications and "Mark all read" / "View all" links.
  - `resources/views/notifications/index.blade.php`: full notification feed with semantic icons (rose warning icon for shortage alerts, sky/emerald/rose icons for leave updates), relative timestamps, direct action deep links, and responsive card styling.

### Verification
- Pest feature tests verify:
  - Authenticated user can list, mark single as read, and mark all as read.
  - User A attempting to mark User B's notification UUID returns `404` / `403`.

---

## Phase 7 Exit Gate

- [ ] Student leave submission, overlap check, enrollment check, and pending cancellation fully working.
- [ ] Teacher leave approve/reject queue atomically syncs approved leaves into `attendances` + `attendance_audits` (`leave_synced`).
- [ ] Real-time `<75%` shortage detection fires deduplicated database + optional mail notifications with exact recovery hints.
- [ ] Topbar notification bell and Notification Center work cleanly across mobile and desktop.
- [ ] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
