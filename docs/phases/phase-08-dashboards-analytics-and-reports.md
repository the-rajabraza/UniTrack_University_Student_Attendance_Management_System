# Phase 8: Role Dashboards, Dark Chart.js Analytics & CSV/PDF Reports

> **Goal**: Deliver fast, SQL-aggregated, role-specific dashboards for **Administrators**, **Teachers**, and **Students** powered by dark-theme **Chart.js** visualizations, comprehensive multi-filter attendance & shortage reports, and **formula-safe streamed CSV** + **branded PDF (`laravel-dompdf`)** exports.
> **Prerequisite**: Phase 7 Exit Gate passed.
> **Governing Rules**: [04-ui-ux-dark-theme-system.md](../rules/04-ui-ux-dark-theme-system.md), [03-security-and-validation.md](../rules/03-security-and-validation.md), [05-testing-performance-and-git.md](../rules/05-testing-performance-and-git.md)

---

## Sub-Phase 8.1: Role-Specific Dashboards & High-Performance SQL KPIs — [DONE]

### Objective
Replace placeholder dashboards with genuinely insightful, fast-loading role portals built via dedicated Dashboard Services using grouped SQL aggregates (zero N+1 queries!).

### Files to Create
- Services (`app/Services/Dashboard/`):
  - `AdminDashboardService.php`:
    - University-wide KPIs: total active Students, Teachers, Courses, Active Sections, Overall Attendance Rate `%`, Total Shortage Cases (`< 75%`), Pending Leave Requests.
    - Department-wise attendance averages, 30-day attendance trend series, recent `attendance_audits` activity feed, top shortage sections watchlist.
  - `TeacherDashboardService.php`:
    - Teacher-scoped KPIs: Assigned Sections count, Total Enrolled Students, Sessions Held This Semester, Average Class Attendance `%`, Pending Leave Requests needing review, Students Below `75%` in assigned classes.
    - Quick-action cards ("Mark Attendance Today" for each assigned section), recent sessions with edit-window status, at-risk student list.
  - `StudentDashboardService.php`:
    - Student-scoped KPIs: Active Enrolled Courses, Overall Attendance `%`, Courses Below `75%` Warning Count, Pending/Approved Leave Requests.
    - Prominent **Shortage Warning Banner** if any active course is `< 75%`, showing exact recovery classes needed.
    - Per-course attendance card grid with `<x-ui.progress-bar>`, Present/Late/Leave/Absent badges, and recent attendance timeline.
- Controllers (`app/Http/Controllers/`):
  - `Admin\AdminDashboardController`
  - `Teacher\TeacherDashboardController`
  - `Student\StudentDashboardController`
- Views:
  - `resources/views/admin/dashboard.blade.php`
  - `resources/views/teacher/dashboard.blade.php`
  - `resources/views/student/dashboard.blade.php`

### Verification
- Feature tests assert each dashboard returns `200 OK` for its role, displays accurate numbers matching seeded/factory records, and triggers zero `LazyLoadingViolationException` errors.

---

## Sub-Phase 8.2: Interactive Dark-Theme Chart.js Visualizations — [DONE]

### Objective
Wire responsive, high-contrast dark academic Chart.js charts loaded **only** on dashboard and report pages via our dedicated Vite entrypoint (`resources/js/charts.js`).

### Files to Create / Update
- `resources/js/charts/theme.js`:
  - Applies UniTrack dark palette defaults (transparent canvas, slate axis ticks `#94A3B8`, subtle gridlines `rgba(148,163,184,0.10)`, dark slate tooltips `#0F172A`, Inter/JetBrains Mono fonts, `responsive: true`, `maintainAspectRatio: false`).
  - Custom lightweight Chart.js plugin drawing a crisp **75% Shortage Threshold Dashed Reference Line** (`#F43F5E`) on percentage bar/line charts!
- `resources/js/charts.js`:
  - Initializes charts declaratively via `data-chart-config` / `@js(...)` JSON passed safely from Blade views:
    1. **Admin Dashboard**: 30-day University Attendance Trend (Smooth Area Line Chart in Academic Blue `#3B82F6`) + Department Comparison (Horizontal/Vertical Bar Chart with 75% threshold line) + Status Breakdown (Doughnut: Present/Late/Leave/Absent).
    2. **Teacher Dashboard**: Section-by-Section Attendance Average (Bar Chart with 75% line) + Attendance Status Distribution (Doughnut).
    3. **Student Dashboard**: Course-by-Course Attendance Percentage (Bar Chart color-coded Emerald `>=80%`, Amber `75–79.9%`, Rose `<75%` against the 75% threshold line!).
- Load `@vite(['resources/js/charts.js'])` strictly inside dashboard/report layouts (`@push('scripts')`) so CRUD and auth views stay featherweight.

### Verification
- `bun run build` emits a separate chunk for `charts.js`.
- Visual check verifies charts resize fluidly when switching between mobile (`360px`), tablet (`768px`), and desktop (`1440px+`) without clipping labels or overflowing containers.

---

## Sub-Phase 8.3: Filterable Attendance Reports & Shortage Watchlist — [DONE]

### Objective
Provide Administrators and Teachers accurate, multi-dimensional, filterable attendance reports and dedicated **Below-75% Shortage Watchlists** (plus personal summary reports for Students).

### Files to Create
- Readonly DTO: `app/DTOs/Report/ReportFilterData.php` (`semesterId`, `departmentId`, `courseId`, `sectionId`, `studentId`, `dateFrom`, `dateTo`, `shortageOnly`, `search`, `sortBy`, `sortDirection`).
- Form Request: `app/Http/Requests/Report/AttendanceReportFilterRequest.php` (uses `SanitizesInput`, validates all IDs as integers, ISO dates with `date_to >= date_from`, allowlisted `sort_by` & `sort_dir`!).
- Service: `app/Services/Report/AttendanceReportService.php`:
  - `getAttendanceSummaryReport(ReportFilterData $filter, User $actor)`:
    - Automatically scopes Teacher queries to `$actor`'s assigned sections (`teacher_id = $actor->id`) and Student queries to `$actor->id` — impossible to leak unauthorized rows via crafted query parameters!
  - `getShortageList(ReportFilterData $filter, User $actor)`:
    - Returns students with `total_sessions > 0` and `percentage < 75.00%`, sorted by lowest attendance first, including `classes_needed_to_recover`.
- Controllers & Views:
  - `Admin\ReportController` (`routes/admin.php`: `admin.reports.index`, `admin.reports.shortages`)
  - `Teacher\TeacherReportController` (`routes/teacher.php`: `teacher.reports.index`, `teacher.reports.shortages`)
  - `resources/views/reports/index.blade.php` & `resources/views/reports/shortages.blade.php` (fluid responsive filter bar, summary metrics strip, desktop table + mobile card stack, direct Export CSV & Export PDF buttons preserving active query filters!).

### Verification
- Pest feature tests verify:
  - Filtering by course, date range, student, and `shortage_only=1` returns exact expected rows.
  - Teacher attempting to pass another teacher's `section_id` in query string gets scoped/empty or `403` (zero data leak).
  - Invalid `date_to < date_from` or non-integer IDs return validation errors cleanly.

---

## Sub-Phase 8.4: Formula-Safe Streamed CSV & Branded PDF Exports — [DONE]

### Objective
Enable fast, secure, print-ready exporting of attendance summaries and shortage lists to **CSV** and **PDF** across Admin, Teacher, and Student portals.

### Files to Create
- `app/Services/Report/CsvExportService.php`:
  - Returns `Symfony\Component\HttpFoundation\StreamedResponse` with UTF-8 BOM (`\xEF\xBB\xBF`) so Excel renders names cleanly.
  - Streams rows in `500`-row chunks (`O(1)` memory footprint).
  - **Formula-Injection Guard (`neutralizeCell(string $value)`)**: prefixes any string starting with `=`, `+`, `-`, `@`, `\t`, or `\r` with `'`!
  - Clean descriptive filenames (e.g., `unitrack-shortage-report-2026-12-05.csv`).
- `app/Services/Report/PdfExportService.php`:
  - Uses `Barryvdh\DomPDF\Facade\Pdf` (`barryvdh/laravel-dompdf`).
  - Renders clean, crisp, print-optimized Blade PDF templates (`resources/views/exports/pdf/attendance-report.blade.php` and `shortage-report.blade.php`) featuring:
    - UniTrack official academic header + report title + applied filter summary + generated-by & timestamp metadata.
    - High-legibility print typography (crisp white paper background with deep navy `#0F172A` header bars & academic blue `#1D4ED8` accents so printed/archived exam shortage sheets use ink cleanly while staying on-brand!).
    - Highlighted shortage rows (`< 75%`) and summary footer with page numbers.
- Export routes protected by `throttle:exports` (15 exports / min per user) and same role/Policy scope as report viewing.

### Verification
- Unit tests (`tests/Unit/Services/CsvExportServiceTest.php`) prove payloads like `=CMD|' /C calc'!A0`, `+1+1`, `-2+3`, `@SUM(A1:A2)` are safely prefixed with `'`.
- Feature tests (`tests/Feature/Reports/ReportExportTest.php`) assert:
  - CSV endpoint returns `200`, `Content-Type: text/csv; charset=UTF-8`, `Content-Disposition: attachment`, and accurate rows.
  - PDF endpoint returns `200`, `Content-Type: application/pdf`, non-empty PDF binary header (`%PDF-`).
  - Student cannot export university-wide admin reports (`403`).

---

## Phase 8 Exit Gate

- [x] Admin, Teacher, and Student dashboards load with accurate SQL-aggregated KPIs and zero N+1 queries.
- [x] Dark-theme Chart.js charts (with 75% threshold line) render cleanly on mobile and desktop and code-split separately via Vite + Bun.
- [x] Multi-filter Attendance Reports & Shortage Watchlists strictly respect role scoping.
- [x] Streamed formula-safe CSV and branded `laravel-dompdf` PDF exports pass unit & feature tests and rate limiting.
- [x] `./vendor/bin/pint --test`, `./vendor/bin/pest`, and `bun run build` all exit `0`.
