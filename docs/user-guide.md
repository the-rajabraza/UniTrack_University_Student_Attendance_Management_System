# UniTrack — Role-Based User Guide

> **Application**: UniTrack: University Student Attendance Management System
> **Portals Covered**: Administrator, Teacher, and Student
> **Attendance Policy**: Minimum **75.00%** attendance (`Present`, `Late`, and `Approved Leave` count as attended; `Absent` = `0%`).

---

## 1. Signing In & Account Basics

### Supported Sign-In Identifiers
Every user can sign in from the **Login** screen using **either**:
- **Student ID** (Students — e.g., `CSC-24S-050`)
- **Employee ID** (Teachers & Administrators — e.g., `FAC-1001`, `ADM-0001`)
- **Email Address** (optional — works if an email has been added to the account)

### Optional Email & Email-Only Notifications
- Email is **optional** across UniTrack. Users without an email can log in and use every portal feature normally via their Student ID or Employee ID.
- Adding an email address under **Profile** unlocks:
  - Automatic `<75%` attendance shortage warning emails (for Students)
  - Leave submission and decision emails (for Teachers & Students)
  - Self-service password reset links
- Users can verify their active notification email status at any time in the **Email Notification Status** panel on the **Profile** page.

---

## 2. Administrator Handbook

Administrators configure the university academic structure, provision accounts, oversee attendance integrity, and export official reports.

### 2.1 Dashboard Overview
- Open **Dashboard** (`/admin/dashboard`) to monitor live KPI cards (Active Students, Teachers, Active Sections, Sessions Marked, Pending Leaves, and Below-75% Shortage Count).
- Review the **Department Attendance Comparison** bar chart (with a dashed `75%` threshold line), **University Status Breakdown** doughnut chart, **University Shortage Watchlist**, and **Recent Audit Activity** feed.

### 2.2 Setting Up the Academic Structure (Recommended Order)
1. **Departments** (`/admin/departments`): Create academic departments (e.g., `CSC`, `SEN`, `BDS`) with unique uppercase codes.
2. **Semesters** (`/admin/semesters`): Create semesters (`FALL-2026`, etc.), define start/end dates, and mark one semester as the **Current Active Semester** (enforced atomically so only one semester is current at a time).
3. **Courses** (`/admin/courses`): Add courses linked to departments with strict course codes (e.g., `SEN-304`) and credit hours (`1`–`6`).
4. **Users** (`/admin/users`):
   - Create **Teachers** (`FAC-*`) and **Administrators** (`ADM-*`). Email is optional.
   - Manage existing Students (activate/deactivate accounts, update details, or reset credentials).
   - *Safety rule*: Role changes are automatically blocked once a user owns role-bound academic records (sections, enrollments, sessions, or attendance).
5. **Sections & Bulk Enrollments** (`/admin/sections`):
   - Create a section linking a **Course**, **Semester**, and **Teacher**, plus room, schedule label, and seat capacity.
   - Open a section's detail view to **Bulk Enroll** multiple students in one action (capacity limits are strictly enforced; capacity cannot be lowered below active enrollment count).
   - Update individual student enrollment statuses (`Active`, `Dropped`, `Completed`).

### 2.3 Attendance Overrides & Immutable Audit Trail
- **Admin Override** (`/admin/attendance/override` or from a session's detail view): Administrators can override any student's attendance status at any time — even after a Teacher's 24-hour edit window has closed.
- Every override requires a **mandatory justification reason** and automatically writes an immutable record to **Audit Logs** (`/admin/audits`), capturing actor, previous status, new status, reason, IP address, and timestamp.
- **Audit Viewer** (`/admin/audits`): Filter audit history by section, student, actor, action type (`Created`, `Teacher Edited`, `Leave Synced`, `Admin Overridden`), or date range. Audit records can never be edited or deleted.

### 2.4 University Leave Queue & Reports/Exports
- **Leave Requests** (`/admin/leaves`): View and decide (`Approve` or `Reject`) pending student leave requests across the entire university. Approving a leave atomically updates any existing covered attendance records to `Leave` and records `leave_synced` audit entries.
- **Attendance Reports** (`/admin/reports`) & **Shortage List** (`/admin/reports/shortages`): Filter by Semester, Department, Course, Section, Student, Date Range, and Attendance Status (`All`, `Below 75%`, `Safe ≥75%`).
- Click **Export CSV** for a UTF-8, formula-injection-hardened spreadsheet, or **Export PDF** for a branded landscape A4 institutional report.

---

## 3. Teacher Handbook

Teachers schedule class sessions, mark section attendance rapidly, review leave requests for their sections, and monitor at-risk students.

### 3.1 Dashboard Overview
- Open **Dashboard** (`/teacher/dashboard`) to see assigned sections, live marking queue, pending leave count, section-by-section attendance averages (Chart.js with `75%` reference line), and students currently below `75%`.

### 3.2 Scheduling Class Sessions
1. Navigate to **My Sections & Sessions** (`/teacher/sessions`).
2. Select an assigned section and click **New Session**.
3. Enter the **Session Date**, **Start Time**, **End Time**, and optional **Topic** (duplicate overlapping time slots for the same section are blocked automatically).

### 3.3 Marking Attendance in Under 60 Seconds (Mobile & Desktop)
1. Open a session and click **Mark Attendance** (or click directly from the Dashboard quick queue).
2. Click **Mark All Present** to set every enrolled student to `Present` in one tap.
3. Use the live **Search** box or quick status filters to locate only exceptions (absent, late, or excused students) and tap **`P` (Present)**, **`A` (Absent)**, **`L` (Late)**, or **`LV` (Leave)**.
4. Add optional per-student remarks if needed, then click **Save Attendance**.
5. UniTrack atomically saves all rows, logs immutable `created` audit entries, recalculates live percentages, and queues shortage alert emails for any student who dropped below `75%` (with a 24-hour anti-spam cooldown).

### 3.4 Editing Within the 24-Hour Window
- Teachers can reopen and update attendance (or session slot details) for **24 hours** after the session was first marked.
- When editing an existing status, provide a short edit reason so the immutable audit log captures the change cleanly.
- Once 24 hours have passed, the session locks automatically (`Locked`). If a late correction is legitimately needed, ask an Administrator to perform an audited override.

### 3.5 Reviewing Student Leave Requests & Section Reports
- **Leave Review Queue** (`/teacher/leaves`): Review pending leave requests for your assigned sections. Click **Approve** or **Reject**, add optional decision remarks, and confirm.
  - Approving a leave automatically updates any existing attendance rows inside the leave date range to `Leave` (`100%` excused credit) and notifies the student via email (if an email is on file).
- **Reports & Exports** (`/teacher/reports`, `/teacher/reports/shortages`): Filter attendance summaries across your assigned sections and export CSV or PDF rosters at any time.

---

## 4. Student Handbook

Students self-register, monitor real-time attendance compliance across every enrolled course, and submit leave requests online.

### 4.1 Safe Self-Registration
1. Click **Register** on the login page.
2. Enter your **Full Name**, **Department**, **Student ID** (strict format `DEPT-YYT-NNN`, e.g., `CSC-24S-050`), optional **Email Address**, optional **Phone**, and a strong password (minimum 8 characters with uppercase, lowercase, number, and symbol).
3. Your account is created immediately as a **Student** and logged into your Student Dashboard.

### 4.2 Tracking Attendance & Recovery Hints
- **Dashboard** (`/student/dashboard`): View overall attendance `%`, active courses, pending leaves, courses at risk (`<75%`), a visual per-course attendance chart with the `75%` threshold line, and recent attendance records.
- **My Attendance** (`/student/attendance`): Inspect per-section breakdowns (`Present`, `Late`, `Approved Leave`, `Absent`, total sessions, and exact percentage).
  - If a section has **0 conducted sessions**, it displays `N/A` (no false shortage alarm).
  - If a section drops below **75.00%**, a highlighted shortage badge displays your **Recovery Hint** (e.g., *"Attend the next 3 consecutive classes to reach 75.00%"*).
- Click any section to inspect the complete date-by-date session history.

### 4.3 Submitting & Tracking Leave Requests
1. Open **Leave Requests** (`/student/leaves`) and click **Submit Leave Request**.
2. Choose an **Enrolled Section**, **From Date**, **To Date** (maximum 14 days per request; overlapping active leaves for the same section are automatically prevented), and enter a clear **Reason**.
3. Track the status badge (`Pending`, `Approved`, or `Rejected`) along with your Teacher's or Administrator's review remarks.
4. You may **Cancel** a request at any time while it is still `Pending`.

### 4.4 Exporting Personal Attendance Reports
- Open **My Reports** (`/student/reports`) to filter your attendance across enrolled courses and download personal **CSV** or **PDF** attendance statements.
