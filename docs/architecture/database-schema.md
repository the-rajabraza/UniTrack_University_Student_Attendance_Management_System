# UniTrack Database Schema & Domain Math Specification

> **Database Engine**: MySQL `8.4.3` (Laragon) — InnoDB, `utf8mb4` / `utf8mb4_unicode_ci`
> **ORM**: Laravel 13 Eloquent ORM (strict migrations, foreign keys, composite indexes, factories, seeders)
> **Scope**: All 11 proposal tables (`roles`, `users`, `departments`, `courses`, `sections`, `enrollments`, `class_sessions`, `attendances`, `leave_requests`, `attendance_audits`, `notifications`) **plus** a dedicated `semesters` table (fulfilling Section 4's explicit Semester CRUD requirement cleanly in 3NF).

---

## 1. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "assigns role"
    DEPARTMENTS ||--o{ USERS : "affiliates"
    DEPARTMENTS ||--o{ COURSES : "offers"
    SEMESTERS ||--o{ SECTIONS : "schedules"
    COURSES ||--o{ SECTIONS : "instantiates"
    USERS ||--o{ SECTIONS : "teaches (teacher_id)"
    SECTIONS ||--o{ ENROLLMENTS : "contains"
    USERS ||--o{ ENROLLMENTS : "enrolls (student_id)"
    SECTIONS ||--o{ CLASS_SESSIONS : "holds"
    USERS ||--o{ CLASS_SESSIONS : "creates (created_by)"
    CLASS_SESSIONS ||--o{ ATTENDANCES : "records"
    USERS ||--o{ ATTENDANCES : "belongs to (student_id)"
    USERS ||--o{ ATTENDANCES : "marked by (marked_by)"
    ATTENDANCES ||--o{ ATTENDANCE_AUDITS : "tracks changes"
    USERS ||--o{ ATTENDANCE_AUDITS : "performed by (changed_by)"
    SECTIONS ||--o{ LEAVE_REQUESTS : "scoped to"
    USERS ||--o{ LEAVE_REQUESTS : "requested by (student_id)"
    USERS ||--o{ LEAVE_REQUESTS : "reviewed by (reviewed_by)"
    USERS ||--o{ NOTIFICATIONS : "receives (notifiable)"

    ROLES {
        bigint id PK
        string name UK
        string slug UK
        string description
    }
    DEPARTMENTS {
        bigint id PK
        string code UK
        string name UK
        boolean is_active
    }
    SEMESTERS {
        bigint id PK
        string name UK
        string code UK
        date start_date
        date end_date
        string status
        boolean is_current
    }
    USERS {
        bigint id PK
        bigint role_id FK
        bigint department_id FK
        string name
        string email UK
        string roll_number UK
        string employee_id UK
        string phone
        string password
        boolean is_active
    }
    COURSES {
        bigint id PK
        bigint department_id FK
        string code UK
        string title
        tinyint credit_hours
        boolean is_active
    }
    SECTIONS {
        bigint id PK
        bigint course_id FK
        bigint semester_id FK
        bigint teacher_id FK
        string name
        string room
        smallint capacity
        boolean is_active
    }
    ENROLLMENTS {
        bigint id PK
        bigint section_id FK
        bigint student_id FK
        string status
        timestamp enrolled_at
    }
    CLASS_SESSIONS {
        bigint id PK
        bigint section_id FK
        bigint created_by FK
        date session_date
        time start_time
        time end_time
        string topic
        timestamp marked_at
        boolean is_locked
    }
    ATTENDANCES {
        bigint id PK
        bigint class_session_id FK
        bigint student_id FK
        bigint marked_by FK
        string status
        string remarks
        timestamp marked_at
    }
    ATTENDANCE_AUDITS {
        bigint id PK
        bigint attendance_id FK
        bigint changed_by FK
        string action
        string old_status
        string new_status
        text reason
        string ip_address
        timestamp created_at
    }
    LEAVE_REQUESTS {
        bigint id PK
        bigint student_id FK
        bigint section_id FK
        date from_date
        date to_date
        text reason
        string status
        bigint reviewed_by FK
        timestamp reviewed_at
        text review_remarks
    }
    NOTIFICATIONS {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        json data
        timestamp read_at
    }
```

---

## 2. Detailed Table Specifications

> **Design Conventions**:
> - All primary keys are `BIGINT UNSIGNED AUTO_INCREMENT` (except Laravel's `notifications.id` which uses `CHAR(36)` UUID).
> - Enum columns are stored as constrained `VARCHAR(30)` (easier zero-downtime migrations in MySQL than native `ENUM(...)`) and strictly enforced by PHP 8.3 Backed Enums in Eloquent `$casts` and `FormRequest` `Rule::enum(...)`.
> - Soft deletes (`deleted_at`) are used selectively on academic catalog/user tables only where preserving historical integrity is required; **attendance_audits is append-only (never soft-deleted or updated)**.

### 2.1 `roles`
Stores the three canonical RBAC roles.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `name` | `VARCHAR(50)` | NOT NULL, UNIQUE | Display label (`Administrator`, `Teacher`, `Student`) |
| `slug` | `VARCHAR(30)` | NOT NULL, UNIQUE | Immutable identifier (`admin`, `teacher`, `student`) |
| `description` | `VARCHAR(255)` | NULL | Role summary |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

### 2.2 `departments`
Academic departments (e.g., Computer Science, Software Engineering).

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `code` | `VARCHAR(16)` | NOT NULL, UNIQUE | Uppercase short code (`CS`, `SE`, `EE`) |
| `name` | `VARCHAR(120)` | NOT NULL, UNIQUE | Full department name |
| `description` | `TEXT` | NULL | Optional overview |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1` | Deactivation toggle without losing history |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Indexes**: `idx_departments_is_active (is_active)`

### 2.3 `semesters`
Academic terms (e.g., Fall 2026, Spring 2027).

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `code` | `VARCHAR(20)` | NOT NULL, UNIQUE | Canonical code (`FALL-2026`, `SPR-2027`) |
| `name` | `VARCHAR(80)` | NOT NULL, UNIQUE | Display title (`Fall 2026`) |
| `start_date` | `DATE` | NOT NULL | Semester start date |
| `end_date` | `DATE` | NOT NULL | Semester end date (`end_date > start_date`) |
| `status` | `VARCHAR(20)` | NOT NULL, DEFAULT `'upcoming'` | Backed by `SemesterStatus` (`upcoming`, `active`, `archived`) |
| `is_current` | `BOOLEAN` | NOT NULL, DEFAULT `0` | Highlights active default semester in dropdowns |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Indexes**: `idx_semesters_status_current (status, is_current)`

### 2.4 `users`
All Administrators, Teachers, and Students.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `role_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `roles.id` (`RESTRICT`) | Enforces valid role |
| `department_id` | `BIGINT UNSIGNED` | NULL, FK -> `departments.id` (`SET NULL`) | Primary department (required for Students & Teachers) |
| `name` | `VARCHAR(120)` | NOT NULL | Full name |
| `email` | `VARCHAR(191)` | NOT NULL, UNIQUE | Login email (normalized lowercase) |
| `roll_number` | `VARCHAR(32)` | NULL, UNIQUE | Student registration/roll ID (e.g., `FA24-BSE-042`) |
| `employee_id` | `VARCHAR(32)` | NULL, UNIQUE | Teacher/Admin staff ID (e.g., `FAC-1042`) |
| `phone` | `VARCHAR(20)` | NULL | Sanitized digits/phone format |
| `email_verified_at` | `TIMESTAMP` | NULL | Breeze verification timestamp |
| `password` | `VARCHAR(255)` | NOT NULL | Bcrypt/Argon2id hash |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1` | Suspends login without breaking FK history |
| `last_login_at` | `TIMESTAMP` | NULL | Security audit metadata |
| `remember_token` | `VARCHAR(100)` | NULL | Session remember token |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Indexes**:
  - `idx_users_role_active (role_id, is_active)`
  - `idx_users_department_role (department_id, role_id)`
  - `idx_users_name (name)`

### 2.5 `courses`
University courses belonging to a department.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `department_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `departments.id` (`RESTRICT`) | Owning department |
| `code` | `VARCHAR(20)` | NOT NULL, UNIQUE | Course code (e.g., `SEN-304`) |
| `title` | `VARCHAR(150)` | NOT NULL | Course title (e.g., `Web Engineering`) |
| `credit_hours` | `TINYINT UNSIGNED` | NOT NULL, DEFAULT `3` | Strictly integer `1..6` |
| `description` | `TEXT` | NULL | Optional syllabus summary |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1` | Catalog visibility |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Indexes**: `idx_courses_dept_active (department_id, is_active)`

### 2.6 `sections`
A concrete offering of a course in a semester taught by an assigned teacher.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `course_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `courses.id` (`RESTRICT`) | Course offered |
| `semester_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `semesters.id` (`RESTRICT`) | Academic semester |
| `teacher_id` | `BIGINT UNSIGNED` | NULL, FK -> `users.id` (`SET NULL`) | Assigned teacher (must hold `teacher` role) |
| `name` | `VARCHAR(30)` | NOT NULL | Section label (e.g., `A`, `B`, `BSSE-6A`) |
| `room` | `VARCHAR(50)` | NULL | Room / Lab (e.g., `Lab-302`) |
| `capacity` | `SMALLINT UNSIGNED` | NOT NULL, DEFAULT `50` | Max student seats (`1..500`) |
| `schedule_summary` | `VARCHAR(120)` | NULL | Readable slot (e.g., `Mon/Wed 10:00-11:30`) |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `1` | Active offering flag |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Unique Constraint**: `uq_sections_course_semester_name (course_id, semester_id, name)`
- **Indexes**:
  - `idx_sections_teacher_active (teacher_id, is_active)`
  - `idx_sections_semester_course (semester_id, course_id)`

### 2.7 `enrollments`
Many-to-many join table enrolling students into sections.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `section_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sections.id` (`RESTRICT`) | Target section |
| `student_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users.id` (`RESTRICT`) | Enrolled student (`student` role) |
| `status` | `VARCHAR(20)` | NOT NULL, DEFAULT `'active'` | Backed by `EnrollmentStatus` (`active`, `dropped`, `completed`) |
| `enrolled_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Enrollment timestamp |
| `last_shortage_notified_at` | `TIMESTAMP` | NULL | Cooldown tracker preventing duplicate shortage spam |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Unique Constraint**: `uq_enrollments_section_student (section_id, student_id)`
- **Indexes**:
  - `idx_enrollments_student_status (student_id, status)`
  - `idx_enrollments_section_status (section_id, status)`

### 2.8 `class_sessions`
Individual lecture/lab instances for a section.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `section_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sections.id` (`RESTRICT`) | Section holding session |
| `created_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users.id` (`RESTRICT`) | Teacher or Admin who created session |
| `session_date` | `DATE` | NOT NULL | Calendar date of lecture |
| `start_time` | `TIME` | NOT NULL | Start time (`HH:MM:SS`) |
| `end_time` | `TIME` | NOT NULL | End time (`end_time > start_time`) |
| `topic` | `VARCHAR(180)` | NULL | Lecture topic/notes |
| `marked_at` | `TIMESTAMP` | NULL | Timestamp when initial attendance was saved (anchors the **24-hour teacher edit window**) |
| `is_locked` | `BOOLEAN` | NOT NULL, DEFAULT `0` | Optional Admin manual lock |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Unique Constraint**: `uq_class_sessions_section_date_start (section_id, session_date, start_time)`
- **Indexes**:
  - `idx_class_sessions_section_date (section_id, session_date)`
  - `idx_class_sessions_date (session_date)`

### 2.9 `attendances`
Per-student attendance record for a specific class session.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `class_session_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `class_sessions.id` (`CASCADE`) | Parent class session |
| `student_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users.id` (`RESTRICT`) | Student marked |
| `marked_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users.id` (`RESTRICT`) | Last actor who marked/updated |
| `status` | `VARCHAR(20)` | NOT NULL | Backed by `AttendanceStatus` (`present`, `absent`, `late`, `leave`) |
| `remarks` | `VARCHAR(255)` | NULL | Optional teacher/admin note |
| `marked_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | When status was recorded |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Unique Constraint**: `uq_attendances_session_student (class_session_id, student_id)`
- **Indexes**:
  - `idx_attendances_student_status (student_id, status)`
  - `idx_attendances_session_status (class_session_id, status)`

### 2.10 `attendance_audits`
**Immutable append-only** audit ledger for every attendance write, teacher edit, leave sync, and admin override.

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `attendance_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `attendances.id` (`CASCADE`) | Target attendance row |
| `changed_by` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users.id` (`RESTRICT`) | Acting user |
| `action` | `VARCHAR(30)` | NOT NULL | Backed by `AttendanceAuditAction` (`created`, `updated`, `admin_override`, `leave_synced`) |
| `old_status` | `VARCHAR(20)` | NULL | Previous status (`NULL` on initial creation) |
| `new_status` | `VARCHAR(20)` | NOT NULL | Resulting status |
| `reason` | `TEXT` | NULL | Mandatory for post-initial edits & admin overrides |
| `ip_address` | `VARCHAR(45)` | NULL | Request IPv4/IPv6 |
| `created_at` | `TIMESTAMP` | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Immutable event timestamp (no `updated_at`) |

- **Indexes**:
  - `idx_attendance_audits_attendance_created (attendance_id, created_at)`
  - `idx_attendance_audits_changed_by (changed_by, created_at)`

### 2.11 `leave_requests`
Student leave submissions reviewed by the section's assigned Teacher (or Admin).

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AI | Primary key |
| `student_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `users.id` (`RESTRICT`) | Submitting student |
| `section_id` | `BIGINT UNSIGNED` | NOT NULL, FK -> `sections.id` (`RESTRICT`) | Enrolled section |
| `from_date` | `DATE` | NOT NULL | Leave start date |
| `to_date` | `DATE` | NOT NULL | Leave end date (`to_date >= from_date`) |
| `reason` | `TEXT` | NOT NULL | Sanitized leave explanation (10–1000 chars) |
| `status` | `VARCHAR(20)` | NOT NULL, DEFAULT `'pending'` | Backed by `LeaveRequestStatus` (`pending`, `approved`, `rejected`, `cancelled`) |
| `reviewed_by` | `BIGINT UNSIGNED` | NULL, FK -> `users.id` (`SET NULL`) | Teacher/Admin reviewer |
| `reviewed_at` | `TIMESTAMP` | NULL | Decision timestamp |
| `review_remarks` | `TEXT` | NULL | Approval/rejection note |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Indexes**:
  - `idx_leave_requests_section_status (section_id, status)`
  - `idx_leave_requests_student_status (student_id, status)`
  - `idx_leave_requests_dates (from_date, to_date)`

### 2.12 `notifications` (Laravel Standard Database Notifications Table)
In-app notification store (shortage alerts, leave approval/rejection alerts).

| Column | Type | Constraints | Purpose |
| :--- | :--- | :--- | :--- |
| `id` | `CHAR(36)` | PK (UUID) | Notification UUID |
| `type` | `VARCHAR(255)` | NOT NULL | Notification FQCN |
| `notifiable_type` | `VARCHAR(255)` | NOT NULL | Polymorphic owner (`App\Models\User`) |
| `notifiable_id` | `BIGINT UNSIGNED` | NOT NULL | Recipient user ID |
| `data` | `TEXT` / `JSON` | NOT NULL | Structured payload (title, message, section_id, percentage, url) |
| `read_at` | `TIMESTAMP` | NULL | Unread when `NULL` |
| `created_at` / `updated_at` | `TIMESTAMP` | NULL | Timestamps |

- **Indexes**: `idx_notifications_notifiable (notifiable_type, notifiable_id, read_at)`

### 2.13 Laravel Framework Infrastructure Tables
Managed by default Laravel 13 migrations:
- `password_reset_tokens` (Breeze password resets)
- `sessions` (database session driver — enables secure session management)
- `cache` & `cache_locks` (fast local caching without requiring Redis in Laragon)
- `jobs`, `job_batches`, `failed_jobs` (optional async notification/mail queue support)

---

## 3. Attendance Percentage & Shortage Math Specification

All calculations live exclusively inside `App\Services\Attendance\AttendanceCalculationService`.

### 3.1 Definitions per `(student_id, section_id)`
- Let $T$ = total marked attendance sessions for the student in that section (`present + late + leave + absent`).
- Let $P$ = count of `present` sessions.
- Let $L$ = count of `late` sessions.
- Let $E$ = count of `leave` (approved/excused) sessions.
- Let $A$ = count of `absent` sessions.
- Credited sessions:
  $$C = P + L + E$$
  *(Per locked business rule: `Present` = 100%, `Late` = 100%, Approved `Leave` = Excused/100% credit, `Absent` = 0%.)*

### 3.2 Percentage Formula & Edge Cases
- **When $T = 0$** (no sessions conducted/marked yet):
  - `percentage = null` (displayed in UI as `—` / `No sessions yet`)
  - `is_shortage = false` (a new student with 0 sessions is **never** falsely flagged as short!)
- **When $T > 0$**:
  $$\text{Percentage} = \text{round}\left(\frac{C}{T} \times 100,\ 2\right)$$
- **Shortage Status**:
  - `is_shortage = ($percentage < config('unitrack.shortage_threshold', 75.00))`
- **Recovery Hint (Value-Add Senior Metric)**:
  - For any student below $75.00\%$, calculate the exact minimum consecutive upcoming `Present` classes $x$ required to recover to $\ge 75\%$:
    $$\frac{C + x}{T + x} \ge 0.75 \implies x = \max\left(0,\ \lceil 3T - 4C \rceil\right)$$
  - For students $\ge 75.00\%$, optionally show safe buffer classes remaining before dropping below $75\%$:
    $$b = \max\left(0,\ \left\lfloor \frac{4C - 3T}{3} \right\rfloor\right)$$
  *(Displayed cleanly on Student Course Cards and Shortage Reports — genuinely useful academic UX!)*

### 3.3 24-Hour Teacher Edit Window Formula
- Reference timestamp: `$anchor = $session->marked_at ?? $session->created_at`.
- Editable by assigned Teacher when:
  - `! $session->is_locked` **AND** `now()->lessThanOrEqualTo($anchor->copy()->addHours(config('unitrack.teacher_edit_window_hours', 24)))`.
- Editable by Administrator:
  - Always permitted (even after 24 hours or when locked), **requiring a mandatory non-empty `override_reason`** logged as `action = admin_override` in `attendance_audits`.
