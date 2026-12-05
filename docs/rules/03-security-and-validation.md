# Rule 03: Security, RBAC, Input Sanitization & Type-Locked Validation

> **Mandate**: Defense-in-depth across every route, form, model, query, and export.
> **Core Principle**: **Never trust client input.** Client-side constraints improve UX and block invalid characters immediately; server-side `FormRequest` sanitization, strict validation, and Policies enforce true security.

---

## 1. Role-Based Access Control (RBAC) Matrix

Enforced through **three independent layers**:
1. **Route Middleware**: `auth`, `active` (`EnsureAccountIsActive`), `role:<slug>` (`EnsureUserHasRole`).
2. **Laravel Policies & Gates**: Every resource action calls `$this->authorize(...)` to prevent horizontal privilege escalation (**IDOR**).
3. **Scoped Queries**: Repositories scope Teacher queries to `teacher_id = $user->id` and Student queries to `student_id = $user->id`.

| Capability / Module | Administrator (`admin`) | Teacher (`teacher`) | Student (`student`) |
| :--- | :---: | :---: | :---: |
| Self-Register Account | No (Admin provisioned) | No (Admin provisioned) | **Yes** (role forced to `student`) |
| Login / Logout / Password Reset / Own Profile | Yes | Yes | Yes |
| Users CRUD (Create Admins, Teachers, Students; Deactivate) | **Full** | None | None |
| Departments, Semesters & Courses CRUD | **Full** | Read-only (assigned context) | Read-only (enrolled context) |
| Sections CRUD & Teacher Assignment | **Full** | View assigned sections only | View enrolled sections only |
| Student Enrollments (Enroll / Drop / Bulk Enroll) | **Full** | View roster of assigned sections | View own enrollments only |
| Create Class Sessions | Full (any section) | **Assigned sections only** | None |
| Mark Bulk Attendance | Full (any section) | **Assigned sections only** | None |
| Edit Attendance Within 24h Window | Full (logged) | **Assigned sections within 24h** | None |
| Edit Attendance After 24h / Locked Session | **Admin Override** (reason required) | **Denied (403)** | None |
| View `attendance_audits` History | **Full (university-wide)** | Assigned sections only | None |
| Submit Leave Request | None | None | **Own active enrolled sections** |
| Cancel Own Pending Leave Request | None | None | **Own pending requests only** |
| Approve / Reject Leave Requests | **Full (override/review)** | **Assigned sections only** | None |
| Dashboards & Charts | University-wide KPIs | Assigned classes & watchlists | Personal course % & history |
| Reports & Shortage Lists | University-wide filters | **Assigned sections only** | Personal attendance summary |
| Export Reports (CSV / PDF) | **University-wide** | **Assigned sections only** | Personal attendance PDF/CSV |
| Email Notifications (Only When Email Is Added) | None / optional system mail | New leave requests (only if Teacher has `email`) | Shortage (<75%) & leave decisions (only if Student has `email`); **no in-app or other notifications** |

---

## 2. Authentication, Registration & Session Security

1. **Student Self-Registration & Optional Email Hardening**:
   - The registration form collects: `name`, `roll_number` (required unique login ID), `department_id`, `email` (**optional** — required only to receive email alerts or password reset links), `phone` (optional), `password`, `password_confirmation`.
   - Login accepts a single `login` credential (**Roll Number**, **Employee ID**, or **Email** if added): strings containing `@` match lowercase `users.email`; all others match uppercase `roll_number` or `employee_id`.
   - Password reset works for users with a non-null `email` and always displays a non-enumerating guidance message (users without an email ask an Administrator to reset their password).
   - The server **explicitly queries `Role::where('slug', UserRole::Student->value)->firstOrFail()`** and sets `role_id` internally.
   - Any spoofed `role`, `role_id`, `is_active`, or `employee_id` parameter in the HTTP payload is **completely ignored** and excluded from `$fillable` / validated payloads.
2. **Password Policy**:
   - Minimum 8 characters, mixed case, numbers, and symbols (`Password::min(8)->mixedCase()->numbers()->symbols()`).
   - Hashed via Laravel's default `bcrypt` / `argon2id` (`Hash::make` / `hashed` model cast).
3. **Account Status Enforcement**:
   - `EnsureAccountIsActive` middleware checks `$request->user()->is_active`. Deactivated accounts are immediately logged out, their session invalidated, and redirected to login with a clear error.
4. **Session Hardening**:
   - Database session driver (`SESSION_DRIVER=database`), encrypted payloads (`SESSION_ENCRYPT=true`), `HttpOnly`, `SameSite=Lax`, `Secure` cookie in HTTPS production.
   - Regenerate session ID on login (`$request->session()->regenerate()`) and invalidate + regenerate CSRF token on logout.
5. **Rate Limiting (`AppServiceProvider::configureRateLimiting`)**:
   - `login`: 5 attempts / minute per `login|ip`
   - `register`: 5 attempts / hour per `ip`
   - `password-reset`: 5 attempts / hour per `email|ip`
   - `leave-submit`: 10 submissions / hour per user ID
   - `exports`: 15 CSV/PDF exports / minute per user ID

---

## 3. Input Sanitization Pipeline (Mandatory on Every FormRequest)

Every `FormRequest` extends or uses a shared `SanitizesInput` concern executed inside `prepareForValidation()` **before** Laravel validation runs:

1. **Null & Whitespace Normalization**: Trim leading/trailing whitespace; collapse repeated internal spaces on single-line inputs; normalize line breaks (`\r\n` -> `\n`) on multi-line textareas.
2. **Control Character & HTML Stripping**: Strip ASCII control chars (`[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]`) and `strip_tags()` on all plain-text fields (no rich HTML input exists anywhere in UniTrack).
3. **Canonical Casing**:
   - Emails: `mb_strtolower(trim($email))`
   - Academic codes (`department.code`, `course.code`, `semester.code`, `roll_number`, `employee_id`, `section.name`): `mb_strtoupper(trim($value))`
4. **No Silent Corruption of Invalid Types**:
   - On server-side validation, **reject** invalid types cleanly (e.g., if a malicious client bypasses the browser and POSTs `"abc"` to `credit_hours`, server validation returns a `422` validation error `"Credit hours must be a whole number between 1 and 6"` rather than silently casting `"abc"` to `0`!).

---

## 4. Strict Type-Locked Input Controls (Client + Server Matrix)

Every input field enforces **only the exact characters and domain values required** — immediately on the client (via reusable Blade components + Alpine.js input guards) **and** strictly on the server (via `FormRequest` rules):

| Input Category | Example Fields | Client-Side Type-Lock (Blade + Alpine.js) | Server-Side `FormRequest` Rules |
| :--- | :--- | :--- | :--- |
| **Strict Whole Numbers** | `credit_hours`, `capacity`, `per_page`, numeric IDs | `type="text"` or `type="number"` with `inputmode="numeric"`, `pattern="[0-9]*"`, Alpine `@keydown` / `@input` / `@paste` filter blocking **all non-digit chars** (`e`, `E`, `+`, `-`, `.`, letters, symbols); `min` & `max` attributes | `['required', 'integer', 'regex:/^\d+$/', 'min:1', 'max:6']` (rejects strings, decimals, negatives, `1e3`) |
| **Phone Number** | `users.phone` | `type="tel"`, `inputmode="tel"`, max 16 chars, Alpine filter allowing **only digits `0-9` and a single optional leading `+`** | `['nullable', 'string', 'regex:/^\+?[0-9]{10,15}$/']` |
| **Person Full Name** | `users.name` | Text input blocking digits and HTML/script symbols (`<`, `>`, `{`, `}`, `;`), `minlength="2"`, `maxlength="120"` | `['required', 'string', 'min:2', 'max:120', 'regex:/^[\p{L}\s.\'-]+$/u']` |
| **Email Address (Optional)** | `users.email` | `type="email"`, `autocomplete="email"`, `maxlength="191"`, optional helper hint explaining email-only alerts, no spaces allowed | `['nullable', 'string', 'lowercase', 'email:rfc', 'max:191', Rule::unique('users')->ignore($id)]` |
| **Department Code** | `departments.code` | Auto-uppercase, allows **only `A-Z` and `0-9`** (`maxlength="16"`) | `['required', 'string', 'min:2', 'max:16', 'regex:/^[A-Z0-9]+$/', Rule::unique('departments')]` |
| **Course Code** | `courses.code` | Auto-uppercase, allows **only `A-Z`, `0-9`, `-`** (`maxlength="20"`, e.g. `SEN-304`) | `['required', 'string', 'regex:/^[A-Z]{2,6}-?[0-9]{2,4}[A-Z]?$/', Rule::unique('courses')]` |
| **Student ID (`roll_number`)** | `users.roll_number` | Auto-dash Alpine mask (`CSC-24S-050`, `maxlength="11"`): first 3 capital letters (`A-Z`) -> auto `-` -> 3-char letter+number batch (`24S`) -> auto `-` -> last 3 digits only (`0-9`) | `['required', 'string', 'size:11', 'regex:/^[A-Z]{3}-(?:[0-9]{2}[A-Z]\|[A-Z][0-9]{2})-[0-9]{3}$/', Rule::unique('users')]` |
| **Employee ID** | `users.employee_id` | Auto-uppercase, allows **only `A-Z`, `0-9`, `-`** (`maxlength="32"`, e.g. `FAC-1042`) | `['required', 'string', 'min:4', 'max:32', 'regex:/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/', Rule::unique('users')]` |
| **Section Name / Room** | `sections.name`, `sections.room` | Allows `A-Z`, `0-9`, space, `-` (`maxlength="30"` / `"50"`) | `['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\s-]+$/']` |
| **Dates & Date Ranges** | `session_date`, `from_date`, `to_date`, `start_date`, `end_date` | Native `type="date"` with dynamic `min`/`max` bindings in Alpine.js | `['required', 'date_format:Y-m-d']` + `after_or_equal:from_date` / `after:start_date` |
| **Class Times** | `start_time`, `end_time` | Native `type="time"` | `['required', 'date_format:H:i']` + `after:start_time` |
| **Enum Selections** | `status` (attendance, leave, semester, enrollment) | Locked `<select>` or segmented radio pills | `['required', Rule::enum(AttendanceStatus::class)]` |
| **Relational IDs** | `department_id`, `section_id`, `student_id`, `teacher_id` | Searchable select bound to server options | `['required', 'integer', Rule::exists(...)->where(...)]` (e.g., `teacher_id` MUST belong to an active user with `teacher` role; `student_id` MUST be actively enrolled in that section!) |
| **Reasons / Remarks / Topics** | `leave_requests.reason`, `attendance_audits.reason`, `topic` | Character counter (`0 / 1000`), plain text only | `['required', 'string', 'min:10', 'max:1000']` (stripped of HTML tags & control chars) |

---

## 5. OWASP Top 10 & Web Application Hardening

1. **CSRF Protection**: Enabled globally on all `web` routes; every state-changing form includes `@csrf`; destructive actions use `POST`/`PUT`/`PATCH`/`DELETE` (never `GET` links for deletes, approvals, or lock toggles).
2. **XSS Prevention**:
   - Always render dynamic data with Blade `{{ $value }}` (auto `htmlspecialchars`).
   - **Ban `{!! !!}`** on any database or user-derived string.
   - Pass server JSON to Alpine.js / Chart.js strictly via `@js($data)` (safe JSON encoding).
3. **SQL Injection Prevention**:
   - All queries use Eloquent ORM or parameterized query bindings.
   - Dynamic `ORDER BY` columns and sort directions (`asc`/`desc`) are strictly allowlisted.
4. **Mass Assignment Protection**:
   - Explicit `$fillable` on every model; `$request->validated()` only; `Model::preventSilentlyDiscardingAttributes()` enabled in development/testing.
5. **IDOR (Broken Object Level Authorization) Prevention**:
   - Every route with `{section}`, `{session}`, `{attendance}`, `{leaveRequest}`, or `{student}` authorizes via its Policy before reading or mutating data.
   - Feature tests explicitly verify that Teacher A gets `403 Forbidden` when attempting to view/mark Teacher B's section, and Student A gets `403` when accessing Student B's attendance or leave requests.
6. **HTTP Security Headers Middleware (`App\Http\Middleware\SecurityHeaders`)**:
   - `X-Content-Type-Options: nosniff`
   - `X-Frame-Options: SAMEORIGIN`
   - `Referrer-Policy: strict-origin-when-cross-origin`
   - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
   - `Strict-Transport-Security: max-age=31536000; includeSubDomains` (applied automatically when request is HTTPS / production)
7. **CSV Formula Injection Protection**:
   - Before writing any cell in `CsvExportService`, if a string starts with `=`, `+`, `-`, `@`, `\t`, or `\r`, prefix it with a single quote `'` so Excel/LibreOffice never executes formulas.
8. **Audit Trail Immutability & Sensitive Log Redaction**:
   - `attendance_audits` has no `update` or `delete` endpoints, no `updated_at` column, and ORM guards preventing mutation.
   - Never log passwords, session tokens, or reset tokens. Production runs with `APP_DEBUG=false` and custom Blade error pages (`403`, `404`, `419`, `429`, `500`).
