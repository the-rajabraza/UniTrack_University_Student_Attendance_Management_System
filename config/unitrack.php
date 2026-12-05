<?php

declare(strict_types=1);

/**
 * UniTrack: University Student Attendance Management System — Domain Configuration.
 *
 * Single source of truth for attendance calculation rules, shortage thresholds,
 * temporal teacher edit windows, pagination caps, and Email-only notification behavior.
 * Never hardcode magic numbers in Services, Controllers, or Blade views.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Minimum Attendance Threshold (%)
    |--------------------------------------------------------------------------
    |
    | Students whose credited attendance percentage in an active enrolled
    | section drops strictly below this value (with at least 1 marked session)
    | are flagged as in shortage on dashboards/reports and eligible for an
    | Email shortage alert (if they have added an email address).
    |
    */

    'shortage_threshold' => (float) env('UNITRACK_SHORTAGE_THRESHOLD', 75.00),

    /*
    |--------------------------------------------------------------------------
    | Teacher Attendance Edit Window (Hours)
    |--------------------------------------------------------------------------
    |
    | Assigned teachers may create and update attendance records for a class
    | session within this many hours from the initial marking timestamp.
    | After expiration (or when manually locked), only an Administrator may
    | override records, and a mandatory audit reason is enforced.
    |
    */

    'teacher_edit_window_hours' => (int) env('UNITRACK_TEACHER_EDIT_WINDOW_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Attendance Credit Weights
    |--------------------------------------------------------------------------
    |
    | Present always counts at 100% and Absent at 0%. Per locked academic
    | policy, Late arrivals and approved Leave (excused) both count favorably
    | as credited sessions toward the 75% threshold.
    |
    */

    'late_counts_as_present' => (bool) env('UNITRACK_LATE_COUNTS_AS_PRESENT', true),

    'approved_leave_counts_as_present' => (bool) env('UNITRACK_APPROVED_LEAVE_COUNTS_AS_PRESENT', true),

    /*
    |--------------------------------------------------------------------------
    | Pagination Safeguards
    |--------------------------------------------------------------------------
    |
    | Repositories enforce these bounds on all paginated index and report
    | queries so unbounded result sets never exhaust server memory.
    |
    */

    'pagination' => [
        'default_per_page' => 15,
        'max_per_page' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Email-Only Notifications Policy
    |--------------------------------------------------------------------------
    |
    | UniTrack sends Email notifications ('mail') EXCLUSIVELY and ONLY to
    | users who have added a non-empty email address on their account.
    | In-app, database, SMS, and push channels are permanently disabled.
    | Cooldown hours prevent duplicate shortage emails while a student
    | remains continuously below the threshold.
    |
    */

    'notifications' => [
        'channel' => 'mail',
        'send_email_alerts' => (bool) env('UNITRACK_EMAIL_ALERTS', true),
        'shortage_cooldown_hours' => (int) env('UNITRACK_SHORTAGE_COOLDOWN_HOURS', 24),
    ],

];
