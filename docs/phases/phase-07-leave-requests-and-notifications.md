# Phase 7: Leave Request Workflow, Attendance Sync & Email-Only Shortage Alerts

> **Goal**: Implement the complete Student leave request submission lifecycle, Teacher approve/reject review queue with **automatic transactional synchronization into `attendances` + `attendance_audits`**, and real-time **Email-only notifications** (`['mail']`) strictly for users who have added an `email` address — with **zero** in-app bell UI, **zero** database notifications table, and **zero** other notification channels.
> **Prerequisite**: Phase 6 Exit Gate passed.
> **Governing Blueprints**: [system-architecture.md §5.2](../architecture/system-architecture.md), [database-schema.md](../architecture/database-schema.md), [03-security-and-validation.md](../rules/03-security-and-validation.md)

---

## Sub-Phase 7.1: Leave Request Repository, DTOs & Student Submission Flow — [DONE]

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
  - `submit(LeaveSubmissionData)`: rejects overlapping pending/approved leave requests for the same section; persists `pending` leave; emails the section's assigned Teacher **only if the Teacher has an `email` on file** (silently skipped otherwise)!
  - `cancel(LeaveRequest, User)`: authorizes owner + ensures status is still `pending`, transitions to `cancelled`.
- Controller & Views:
  - `App\Http\Controllers\Student\StudentLeaveController` (`routes/student.php`, rate-limited `throttle:leave-submit`)
  - `resources/views/student/leaves/index.blade.php` & `create.blade.php` (clear status badges, date-range picker with Alpine dynamic `min` on `to_date`, live character counter `0 / 1000`, cancel confirmation modal).

### Verification
- Pest feature tests verify:
  - Student submits valid leave for enrolled section -> saved as `pending`; email sent to Teacher if Teacher has an `email`, skipped cleanly with zero errors if Teacher's `email` is `null`.
  - Submitting leave for a section the student is NOT enrolled in returns `422` / `403`.
  - Submitting overlapping dates or `to_date < from_date` or `< 10` char reason returns `422`.
  - Student can cancel a `pending` request, cannot cancel an already `approved`/`rejected` request, and cannot cancel another student's request (`403`).

---

## Sub-Phase 7.2: Teacher Leave Review Queue & Automatic Attendance Sync — [DONE]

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
    4. Dispatches `LeaveRequestDecided` event -> sends `LeaveRequestStatusNotification` (**Email-only**, strictly when the Student has an `email` on file; silently skipped otherwise).
- Controller & Views:
  - `App\Http\Controllers\Teacher\LeaveReviewController` (`routes/teacher.php`) + Admin review access (`routes/admin.php`)
  - `resources/views/teacher/leaves/index.blade.php` (tabs for `Pending`, `Approved`, `Rejected`; displays student's current attendance `%` right beside the leave request so the teacher makes an informed decision! Approve & Reject modals with remarks).

### Verification
- Pest feature tests verify:
  - Approving a leave covering 2 existing sessions where the student was `absent` updates both `attendances` rows to `leave`, creates 2 `attendance_audits` rows with `action = leave_synced`, recalculates student attendance upward, and emails the student (only if `email` is present; skips silently if `email` is `null`)!
  - Rejecting a leave requires `review_remarks`, leaves `attendances` completely untouched, and emails the student (only if `email` is present).
  - Teacher B attempting to review a leave for Teacher A's section gets `403 Forbidden`.
  - Attempting to re-approve an already rejected leave fails cleanly.

---

## Sub-Phase 7.3: Real-Time <75% Shortage Detection & Email-Only Notifications — [DONE]

### Objective
Automatically detect when any student's attendance in an active section drops below the `75.00%` threshold and deliver timely **Email-only** alerts strictly to users who have added an `email` address — never sending any other notification channel and silently skipping users without an `email`.

### Files to Create
- Service: `app/Services/Attendance/ShortageDetectionService.php`:
  - `evaluateForSectionStudents(Section $section, array $studentIds)`:
    1. Fetches bulk attendance summaries for affected students via `AttendanceRepositoryInterface` (single grouped SQL query!).
    2. For each student where `$summary->totalSessions > 0 && $summary->isShortage`:
       - **Strict Email Guard**: If `! $student->hasNotificationEmail()` (`blank($student->email)`), **skip silently** (do not dispatch any notification and do not stamp `last_shortage_notified_at` — so if the student adds an email later, future evaluations can alert them!).
       - Checks `$enrollment->last_shortage_notified_at` against `config('unitrack.notifications.shortage_cooldown_hours', 24)`.
       - If never notified OR cooldown elapsed: dispatches `AttendanceShortageNotification` (Mail only) to the student and updates `$enrollment->last_shortage_notified_at = now()`.
    3. If a student recovers back to `>= 75.00%`, clears `last_shortage_notified_at = null` so if they ever drop below 75% again later in the semester, they immediately receive a fresh email alert (if they have an email on file)!
- Events & Listeners:
  - `App\Events\AttendanceRecorded` -> `EvaluateAttendanceShortages` listener
  - `App\Events\LeaveRequestDecided` -> `SendLeaveDecisionNotification` listener
- Email-Only Notifications (`app/Notifications/`):
  - **Shared Guard Rule across ALL Notification classes**:
    ```php
    public function via(object $notifiable): array
    {
        if (! config('unitrack.notifications.send_email_alerts', true) || blank($notifiable->email)) {
            return [];
        }

        return ['mail'];
    }
    ```
  - `AttendanceShortageNotification.php` (to Student with `email` — percentage, 75% threshold, recovery classes needed, course link).
  - `LeaveRequestSubmittedNotification.php` (to Teacher with `email` — student name, roll number, section, date range, review link).
  - `LeaveRequestStatusNotification.php` (to Student with `email` — approved/rejected decision, date range, reviewer remarks).

### Verification
- Pest feature tests (`Notification::fake()` & `Mail::fake()`):
  - Marking a student **with an `email`** `absent` causing attendance to drop from `80%` to `66.67%` sends `AttendanceShortageNotification` strictly via `['mail']` channel with accurate percentage and `classes_needed_to_recover`.
  - Marking a student **without an `email` (`email = null`)** below `75%` dispatches **ZERO** notifications and **ZERO** emails and completes cleanly with no exceptions!
  - Marking a second edit 10 minutes later while still below `75%` respects the 24h cooldown (no duplicate email spam!).
  - After recovering `>= 75%` and dropping below `75%` again later, a fresh email IS dispatched (when email is set).
  - Zero-session students never trigger shortage alerts.

---

## Sub-Phase 7.4: Branded Email Templates & Optional-Email Profile Controls — [DONE]

### Objective
Deliver polished UniTrack branded HTML/Markdown email templates and clear user-profile controls so every user understands whether Email notifications are currently active on their account (no in-app bell or other notification UI).

### Files to Create / Update
- Custom Branded Mail Templates (`resources/views/mail/`):
  - `attendance-shortage.blade.php` — clear academic cobalt/slate styled HTML email displaying course code & title, current attendance `%`, `75.00%` minimum requirement, exact consecutive classes needed to recover, and a direct button to view personal attendance.
  - `leave-submitted.blade.php` — crisp summary for assigned Teachers with date range, student roll number, and direct Review Queue CTA.
  - `leave-decision.blade.php` — clear Approved/Rejected badge, date range, reviewer remarks, and note when approved leave has been synced to attendance.
- Profile View Enhancement (`resources/views/profile/edit.blade.php`):
  - Clean **"Email Notification Status"** card inside Profile Settings:
    - When `email` is set: displays calm emerald badge `"Email Alerts Active (student@example.edu)"` explaining which emails are sent (shortage warnings & leave updates).
    - When `email` is blank: displays subtle slate badge `"Email Alerts Off — No email added"` with quick prompt to add an email if they wish to receive alerts or self-service password resets.
- Clean Error Resilience:
  - Wrap mail dispatches in try/catch logging (or queued delivery in production) so a transient SMTP failure never rolls back a saved attendance sheet or leave approval!

### Verification
- Pest unit/feature tests verify:
  - All 3 email templates render cleanly with escaped dynamic values (zero raw XSS injection inside emails).
  - Adding an email on Profile switches email status to active and enables subsequent shortage/leave emails; clearing `email` immediately stops all outgoing emails.
  - `notifications` table does **not** exist in the schema and no `/notifications` route exists.

---

## Phase 7 Exit Gate

- [x] Student leave submission, overlap check, enrollment check, and pending cancellation fully working.
- [x] Teacher leave approve/reject queue atomically syncs approved leaves into `attendances` + `attendance_audits` (`leave_synced`).
- [x] Real-time `<75%` shortage detection and leave updates send **Email-only (`['mail']`)** alerts strictly to users with a non-empty `email`, silently skipping users without an email.
- [x] Zero in-app notifications, zero bell UI, zero `notifications` table, and zero non-email channels exist.
- [x] Branded HTML email templates and Profile optional-email status indicator verified via Pest tests.
- [x] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
