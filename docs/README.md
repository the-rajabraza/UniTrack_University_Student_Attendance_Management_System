# UniTrack: University Student Attendance Management System — Documentation Hub

> **Project Title**: **UniTrack** — *University Student Attendance Management System*
> **Course Context**: Web Engineering (SEN304) — Semester Project
> **Architecture**: Modular Repository-Based MVC + Service Layer (Laravel 13, Eloquent ORM, MySQL 8.4)
> **Frontend**: Blade Components, Tailwind CSS v4 (Dark Cozy Academic Blue & White Theme), Alpine.js, Chart.js, Vite + Bun
> **Current Stage**: Complete — **Phases 1–10 (`1.1`–`10.4`) Done & Verified** (Docker + Dokploy Production & SEN304 Submission Ready)

---

## 1. Documentation Directory Map

```text
.
├── AGENTS.md                                              # Master AI agent & engineering constitution
├── UniTrack_University_Student_Attendance_Management_System.docx  # Original project proposal
└── docs/
    ├── README.md                                          # This file: index, traceability & progress tracker
    ├── deployment-guide.md                                # Docker + Dokploy HTTPS production & operations runbook
    ├── user-guide.md                                      # Role-based Administrator, Teacher & Student handbooks
    ├── architecture/
    │   ├── system-architecture.md                         # Layered Repository-MVC blueprint & directory map
    │   └── database-schema.md                             # Full MySQL 8.4 ERD, tables, constraints & math rules
    ├── rules/
    │   ├── 01-tech-stack-and-environment.md               # Stack versions, Laragon MySQL, Composer, Bun-first rules
    │   ├── 02-architecture-and-coding-standards.md        # Repository/Service/DTO/Enum patterns, Comments, Pint
    │   ├── 03-security-and-validation.md                  # RBAC, Auth, Input Sanitization & Type-Locked Inputs
    │   ├── 04-ui-ux-dark-theme-system.md                  # Dark Blue/White Theme, Tailwind v4, Fonts, Fluid UX
    │   └── 05-testing-performance-and-git.md              # Pest testing, N+1/Performance, Git & Quality Gates
    └── phases/
        ├── 00-roadmap-overview.md                         # Master 10-phase / 41-sub-phase execution map
        ├── phase-01-foundation-and-environment.md         # 1.1 – 1.5
        ├── phase-02-database-and-domain-modeling.md       # 2.1 – 2.4
        ├── phase-03-authentication-and-rbac.md            # 3.1 – 3.4
        ├── phase-04-design-system-and-app-shell.md        # 4.1 – 4.4
        ├── phase-05-academic-and-user-management.md       # 5.1 – 5.4
        ├── phase-06-attendance-management-engine.md       # 6.1 – 6.4
        ├── phase-07-leave-requests-and-notifications.md   # 7.1 – 7.4
        ├── phase-08-dashboards-analytics-and-reports.md   # 8.1 – 8.4
        ├── phase-09-security-hardening-and-testing.md     # 9.1 – 9.4
        └── phase-10-optimization-deployment-and-docs.md   # 10.1 – 10.4
```

---

## 2. Key Technical Decisions (Locked)

| Decision Area | Locked Choice | Rationale |
| :--- | :--- | :--- |
| **Application Roles** | **Administrator**, **Teacher**, **Student** (unified codebase, ignoring group-member task splits) | Delivers all three role-based portals cleanly in one cohesive architecture |
| **Account Creation & Login** | **Student self-registration** enabled (server locks role to `student`); **Admin** creates Teachers & Admins; `users.email` is **optional** (login via Roll Number, Employee ID, or Email) | Supports university ID-first login while letting users opt into email alerts cleanly |
| **Notifications** | **Email-Only (`['mail']`)** strictly for users who have added an `email` — **no** in-app bell, **no** `notifications` table, **no** other channels | Clean, focused alerting with zero noise and graceful silent skip when `email` is blank |
| **CSS & UI Stack** | **Blade + Tailwind CSS v4 + Alpine.js + Chart.js** (replaces Bootstrap 5) | Faster builds, modern CSS-first dark design tokens, fluid responsive precision |
| **Visual Theme** | **Dark-only Cozy Professional Educational Theme** (Midnight Slate + Academic Blue + Crisp White) | Low eye-strain academic aesthetic with WCAG AA/AAA contrast |
| **JS Runtime** | **Bun (`1.3.14+`) ONLY** (fallback to `npm` only if Bun throws an unresolvable package error) | Fast package installs and Vite bundling per project mandate |
| **Attendance Formula** | `Present` = 100%, `Late` = 100%, Approved `Leave` = 100% (excused/favorable), `Absent` = 0% | Clear, fair academic attendance rule centralized in `AttendanceCalculationService` |
| **Shortage Threshold** | **75.00%** per enrolled course/section (configurable via `config/unitrack.php`) | Matches university policy and triggers automated shortage alerts |
| **Teacher Edit Window** | **24 hours** after marking; **Admin override** anytime; every change logged in `attendance_audits` | Prevents silent backdating while allowing legitimate corrections |
| **Authorization** | Dedicated `roles` table + Laravel Middleware + Gates & Policies | Matches proposal database design with zero external RBAC lock-in |
| **Testing & Linting** | **Pest** (Unit + Feature tests) + **Laravel Pint** (`pint.json`) | Modern Laravel 13 standard for expressive tests and consistent formatting |
| **Production Hosting** | **Docker Compose on Dokploy** (3 services: `app` + persistent private `db` + locked `phpmyadmin`, dynamic Dokploy env, zero committed `.env`) | Reproducible Git-push redeploys (`unitrack.rajabrazaprojects.qzz.io`) with persistent MySQL volume & HTTPS via Traefik |

---

## 3. Proposal-to-Phase Traceability Matrix

Every requirement from [UniTrack_University_Student_Attendance_Management_System.docx](../UniTrack_University_Student_Attendance_Management_System.docx) plus senior-engineering upgrades is mapped below:

| Proposal Requirement / Enhancement | Governed By Rule / Blueprint | Implemented In |
| :--- | :--- | :--- |
| Laravel 13 + PHP 8.3+ + Composer + Bun + MySQL (Laragon) | [01-tech-stack-and-environment.md](rules/01-tech-stack-and-environment.md) | [Phase 1](phases/phase-01-foundation-and-environment.md) |
| 11 normalized domain tables (`roles`, `departments`, `semesters`, `users`, `courses`, `sections`, `enrollments`, `class_sessions`, `attendances`, `attendance_audits`, `leave_requests`) — `notifications` table omitted per Email-Only directive | [database-schema.md](architecture/database-schema.md) | [Phase 2](phases/phase-02-database-and-domain-modeling.md) |
| Laravel Breeze auth, login, logout, password reset, session security, Student self-registration, RBAC | [03-security-and-validation.md](rules/03-security-and-validation.md) | [Phase 3](phases/phase-03-authentication-and-rbac.md) |
| Dark Cozy Blue & White Educational UI, Tailwind v4, Fluid Responsive Layout, Type-Locked Inputs, Custom Error Pages | [04-ui-ux-dark-theme-system.md](rules/04-ui-ux-dark-theme-system.md) | [Phase 4](phases/phase-04-design-system-and-app-shell.md) |
| Repository Pattern + Service Layer + CRUD for Users, Departments, Semesters, Courses, Sections, Teacher Assignment, Student Enrollment | [system-architecture.md](architecture/system-architecture.md), [02-architecture-and-coding-standards.md](rules/02-architecture-and-coding-standards.md) | [Phase 5](phases/phase-05-academic-and-user-management.md) |
| Class sessions, sub-60s mobile-first bulk marking (`Present`/`Absent`/`Late`/`Leave`), 24h edit window, Admin override, immutable `attendance_audits` | [database-schema.md](architecture/database-schema.md) | [Phase 6](phases/phase-06-attendance-management-engine.md) |
| Leave request submission, Teacher approve/reject workflow, automatic attendance sync, real-time <75% shortage **Email-Only** alerts (sent only to users with an email added) | [03-security-and-validation.md](rules/03-security-and-validation.md) | [Phase 7](phases/phase-07-leave-requests-and-notifications.md) |
| Role-specific dashboards, Chart.js graphs, multi-criteria filtering, shortage list, formula-safe CSV & branded PDF exports | [04-ui-ux-dark-theme-system.md](rules/04-ui-ux-dark-theme-system.md) | [Phase 8](phases/phase-08-dashboards-analytics-and-reports.md) |
| Security hardening, input sanitization audit, Pest unit & feature suites, Laravel Pint, N+1 & responsive QA | [05-testing-performance-and-git.md](rules/05-testing-performance-and-git.md) | [Phase 9](phases/phase-09-security-hardening-and-testing.md) |
| Production caching, HTTPS deployment runbook, SQL/database scripts, user manuals, final acceptance audit | [05-testing-performance-and-git.md](rules/05-testing-performance-and-git.md) | [Phase 10](phases/phase-10-optimization-deployment-and-docs.md) |

---

## 4. Live Phase Progress Tracker

> Update status values (`Not Started` | `In Progress` | `Done`) as each phase passes its Exit Gate.

| Phase | Title | Sub-Phases | Status |
| :--- | :--- | :--- | :--- |
| **Phase 1** | Foundation, Laravel 13, Laragon MySQL & Bun/Vite Setup | `1.1` – `1.5` | `Done` |
| **Phase 2** | Database Schema, Migrations, Eloquent Models & Seeders | `2.1` – `2.4` | `Done` |
| **Phase 3** | Authentication (Breeze), Student Self-Registration & RBAC | `3.1` – `3.4` | `Done` |
| **Phase 4** | Dark Cozy Academic Design System, Fluid Shell & Strict Inputs | `4.1` – `4.4` | `Done` |
| **Phase 5** | Academic Structure, User Management & Enrollment Modules | `5.1` – `5.4` | `Done` |
| **Phase 6** | Attendance Engine, Sub-60s Bulk Marking, 24h Window & Audits | `6.1` – `6.4` | `Done` |
| **Phase 7** | Leave Request Workflow, Attendance Sync & Email-Only Shortage Alerts | `7.1` – `7.4` | `Done` |
| **Phase 8** | Role Dashboards, Dark Chart.js Analytics & CSV/PDF Reports | `8.1` – `8.4` | `Done` |
| **Phase 9** | Security Hardening, Pest Test Suite, Pint & Responsive QA | `9.1` – `9.4` | `Done` |
| **Phase 10** | Optimization, Docker/Dokploy Deployment Guide & Final Documentation | `10.1` – `10.4` | `Done` |
