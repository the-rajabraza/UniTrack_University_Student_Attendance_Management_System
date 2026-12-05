<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\LeaveRequestStatus;
use App\Enums\SemesterStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Department;
use App\Models\Enrollment;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\Section;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Populates a realistic university dataset for local development and SEN304 demos.
 *
 * Includes:
 * - 3 Departments (`CSC`, `SEN`, `BDS`) & 2 Semesters (`SPR-2026` archived, `FALL-2026` current)
 * - 1 Admin (`ADM-0001`), 4 Teachers (`FAC-1001`..`FAC-1004`), and 30 Students in strict
 *   `CSC-24S-050` format (including accounts intentionally without email to verify
 *   optional-email login and silent notification skipping)
 * - 6 Courses (including `SEN-304 Web Engineering`), 6 active Sections, and Enrollments
 * - 12 ClassSessions per section (including a live session inside the 24h edit window),
 *   realistic Attendance + immutable AttendanceAudit records (~6 students below 75%),
 *   and sample Pending / Approved / Rejected LeaveRequests.
 *
 * Demo password for all seeded accounts: `Password@123`
 */
class AcademicDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $passwordHash = Hash::make('Password@123');

        $adminRole = Role::query()->where('slug', UserRole::Admin->value)->firstOrFail();
        $teacherRole = Role::query()->where('slug', UserRole::Teacher->value)->firstOrFail();
        $studentRole = Role::query()->where('slug', UserRole::Student->value)->firstOrFail();

        // 1. Academic Departments
        $cscDept = Department::query()->updateOrCreate(
            ['code' => 'CSC'],
            [
                'name' => 'Department of Computer Science',
                'description' => 'Core computing, systems programming, algorithms, and databases.',
                'is_active' => true,
            ],
        );

        $senDept = Department::query()->updateOrCreate(
            ['code' => 'SEN'],
            [
                'name' => 'Department of Software Engineering',
                'description' => 'Web engineering, software architecture, quality assurance, and DevOps.',
                'is_active' => true,
            ],
        );

        $bdsDept = Department::query()->updateOrCreate(
            ['code' => 'BDS'],
            [
                'name' => 'Department of Data Science',
                'description' => 'Statistical learning, data visualization, and applied analytics.',
                'is_active' => true,
            ],
        );

        // 2. Semesters
        Semester::query()->updateOrCreate(
            ['code' => 'SPR-2026'],
            [
                'name' => 'Spring 2026',
                'start_date' => '2026-02-02',
                'end_date' => '2026-06-15',
                'status' => SemesterStatus::Archived,
                'is_current' => false,
            ],
        );

        $currentSemester = Semester::query()->updateOrCreate(
            ['code' => 'FALL-2026'],
            [
                'name' => 'Fall 2026',
                'start_date' => '2026-09-07',
                'end_date' => '2027-01-22',
                'status' => SemesterStatus::Active,
                'is_current' => true,
            ],
        );

        // 3. System Administrator
        $admin = User::query()->updateOrCreate(
            ['employee_id' => 'ADM-0001'],
            [
                'role_id' => $adminRole->id,
                'department_id' => null,
                'name' => 'Dr. Tariq Mahmood',
                'email' => 'admin@unitrack.edu',
                'roll_number' => null,
                'phone' => '+923001000001',
                'password' => $passwordHash,
                'is_active' => true,
            ],
        );

        // 4. Faculty Teachers (FAC-1004 intentionally has email = null)
        $teacherDefinitions = [
            ['employee_id' => 'FAC-1001', 'name' => 'Dr. Ayesha Siddiqui', 'email' => 'teacher1@unitrack.edu', 'dept' => $senDept->id, 'phone' => '+923002000001'],
            ['employee_id' => 'FAC-1002', 'name' => 'Prof. Bilal Ahmed', 'email' => 'teacher2@unitrack.edu', 'dept' => $cscDept->id, 'phone' => '+923002000002'],
            ['employee_id' => 'FAC-1003', 'name' => 'Dr. Hina Farooq', 'email' => 'teacher3@unitrack.edu', 'dept' => $bdsDept->id, 'phone' => '+923002000003'],
            ['employee_id' => 'FAC-1004', 'name' => 'Mr. Usman Raza', 'email' => null, 'dept' => $cscDept->id, 'phone' => '+923002000004'],
        ];

        $teachers = [];
        foreach ($teacherDefinitions as $def) {
            $teachers[$def['employee_id']] = User::query()->updateOrCreate(
                ['employee_id' => $def['employee_id']],
                [
                    'role_id' => $teacherRole->id,
                    'department_id' => $def['dept'],
                    'name' => $def['name'],
                    'email' => $def['email'],
                    'roll_number' => null,
                    'phone' => $def['phone'],
                    'password' => $passwordHash,
                    'is_active' => true,
                ],
            );
        }

        // 5. 30 Students in strict `CSC-24S-050` format (6 intentionally without email)
        $studentNames = [
            'Hamza Ali', 'Fatima Zahra', 'Zainab Noor', 'Omar Farooq', 'Hassan Raza',
            'Amina Tariq', 'Saad Malik', 'Mariam Khan', 'Danish Iqbal', 'Hira Sheikh',
            'Bilal Hussain', 'Sana Javed', 'Fahad Mustafa', 'Nida Rehman', 'Taha Siddiqui',
            'Ayesha Nawaz', 'KamranShahid', 'Mahnoor Aslam', 'Zeeshan Haider', 'Rabia Anwar',
            'waleed Akram', 'Laiba Mirza', 'Adeel Chaudry', 'Momina Baig', 'Salman Qureshi',
            'Areeba Sultan', 'Haris Mehmood', 'Khadija Gillani', 'Subhan Lodhi', 'Yusra Kazmi',
        ];

        $studentNames[16] = 'Kamran Shahid';
        $studentNames[20] = 'Waleed Akram';

        $departmentsRotation = [$cscDept, $senDept, $bdsDept];
        $batches = ['24S', '24F', '25S'];
        $students = [];

        for ($i = 0; $i < 30; $i++) {
            $dept = $departmentsRotation[$i % 3];
            $batch = $batches[$i % 3];
            // Include CSC-24S-050 explicitly as the first seeded student for instant demo testing.
            $serialNumber = $i === 0 ? 50 : ($i + 1);
            $rollNumber = $i === 0
                ? 'CSC-24S-050'
                : sprintf('%s-%s-%03d', $dept->code, $batch, $serialNumber);

            // Every 5th student (indices 4, 9, 14, 19, 24, 29) intentionally has no email.
            $hasEmail = ($i % 5) !== 4;
            $email = $hasEmail ? sprintf('student%02d@unitrack.edu', $i + 1) : null;

            $students[] = User::query()->updateOrCreate(
                ['roll_number' => $rollNumber],
                [
                    'role_id' => $studentRole->id,
                    'department_id' => $dept->id,
                    'name' => $studentNames[$i],
                    'email' => $email,
                    'employee_id' => null,
                    'phone' => sprintf('+92311%07d', 1000001 + $i),
                    'password' => $passwordHash,
                    'is_active' => true,
                ],
            );
        }

        // 6. Courses (including proposal course SEN-304 Web Engineering)
        $courseDefinitions = [
            ['code' => 'SEN-304', 'title' => 'Web Engineering', 'credits' => 3, 'dept' => $senDept->id],
            ['code' => 'SEN-312', 'title' => 'Software Architecture and Design', 'credits' => 3, 'dept' => $senDept->id],
            ['code' => 'CSC-205', 'title' => 'Database Management Systems', 'credits' => 4, 'dept' => $cscDept->id],
            ['code' => 'CSC-301', 'title' => 'Operating Systems', 'credits' => 3, 'dept' => $cscDept->id],
            ['code' => 'BDS-210', 'title' => 'Applied Machine Learning', 'credits' => 3, 'dept' => $bdsDept->id],
            ['code' => 'BDS-308', 'title' => 'Data Visualization and Analytics', 'credits' => 3, 'dept' => $bdsDept->id],
        ];

        $courses = [];
        foreach ($courseDefinitions as $cDef) {
            $courses[$cDef['code']] = Course::query()->updateOrCreate(
                ['code' => $cDef['code']],
                [
                    'department_id' => $cDef['dept'],
                    'title' => $cDef['title'],
                    'credit_hours' => $cDef['credits'],
                    'description' => sprintf('Core undergraduate course covering %s.', $cDef['title']),
                    'is_active' => true,
                ],
            );
        }

        // 7. Active Sections in Fall 2026
        $sectionDefinitions = [
            ['course' => 'SEN-304', 'name' => 'BSE-6A', 'teacher' => 'FAC-1001', 'room' => 'Lab-302', 'schedule' => 'Mon / Wed 09:00 - 10:30'],
            ['course' => 'SEN-312', 'name' => 'BSE-6B', 'teacher' => 'FAC-1001', 'room' => 'Room-204', 'schedule' => 'Tue / Thu 11:00 - 12:30'],
            ['course' => 'CSC-205', 'name' => 'BCS-4A', 'teacher' => 'FAC-1002', 'room' => 'Lab-105', 'schedule' => 'Mon / Wed 11:00 - 12:30'],
            ['course' => 'CSC-301', 'name' => 'BCS-5A', 'teacher' => 'FAC-1004', 'room' => 'Room-108', 'schedule' => 'Tue / Thu 09:00 - 10:30'],
            ['course' => 'BDS-210', 'name' => 'BDS-4A', 'teacher' => 'FAC-1003', 'room' => 'Lab-401', 'schedule' => 'Mon / Wed 14:00 - 15:30'],
            ['course' => 'BDS-308', 'name' => 'BDS-6A', 'teacher' => 'FAC-1003', 'room' => 'Lab-402', 'schedule' => 'Fri 09:00 - 12:00'],
        ];

        $sections = [];
        foreach ($sectionDefinitions as $sDef) {
            $sections[] = Section::query()->updateOrCreate(
                [
                    'course_id' => $courses[$sDef['course']]->id,
                    'semester_id' => $currentSemester->id,
                    'name' => $sDef['name'],
                ],
                [
                    'teacher_id' => $teachers[$sDef['teacher']]->id,
                    'room' => $sDef['room'],
                    'capacity' => 45,
                    'schedule_summary' => $sDef['schedule'],
                    'is_active' => true,
                ],
            );
        }

        // 8. Enrollments, 12 ClassSessions per section, Attendances, Audits & Leave Requests
        // Designate 6 student indices (2, 4, 7, 13, 19, 25) as chronic low-attendance (< 75%)
        // so Shortage Watchlists and < 75% warnings display rich realistic data immediately.
        $atRiskIndices = [2, 4, 7, 13, 19, 25];

        foreach ($sections as $secIdx => $section) {
            $teacherId = (int) $section->teacher_id;

            // Enroll 15 students into each section on a rotating slice so students take ~3 courses each.
            $enrolledStudents = [];
            for ($offset = 0; $offset < 15; $offset++) {
                $studentIdx = (($secIdx * 5) + $offset) % 30;
                $student = $students[$studentIdx];

                Enrollment::query()->updateOrCreate(
                    [
                        'section_id' => $section->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'status' => EnrollmentStatus::Active,
                        'enrolled_at' => now()->subWeeks(7),
                    ],
                );

                $enrolledStudents[] = [
                    'model' => $student,
                    'is_at_risk' => in_array($studentIdx, $atRiskIndices, true),
                    'index' => $studentIdx,
                ];
            }

            // Create 12 sessions: 11 historical (> 24h ago) + 1 recent session (marked 2h ago, inside 24h window).
            for ($sessionNum = 1; $sessionNum <= 12; $sessionNum++) {
                $daysAgo = (12 - $sessionNum) * 3;
                $sessionDate = now()->subDays($daysAgo)->toDateString();
                $markedTimestamp = $sessionNum === 12
                    ? now()->subHours(2)
                    : now()->subDays($daysAgo)->setTime(10, 15);

                $classSession = ClassSession::query()->updateOrCreate(
                    [
                        'section_id' => $section->id,
                        'session_date' => $sessionDate,
                        'start_time' => '09:00:00',
                    ],
                    [
                        'created_by' => $teacherId,
                        'end_time' => '10:30:00',
                        'topic' => sprintf('Lecture %02d: Core Module Concepts & Lab Walkthrough', $sessionNum),
                        'marked_at' => $markedTimestamp,
                        'is_locked' => false,
                    ],
                );

                $attendanceRows = [];
                $nowFormatted = now()->toDateTimeString();
                $markedFormatted = $markedTimestamp->toDateTimeString();

                foreach ($enrolledStudents as $entry) {
                    /** @var User $student */
                    $student = $entry['model'];
                    $studentIdx = (int) $entry['index'];
                    $isAtRisk = (bool) $entry['is_at_risk'];

                    // Deterministic realistic status distribution:
                    // - At-risk students attend only 6 or 7 of 12 sessions (50.00% – 58.33% < 75%)
                    // - Regular students attend 10 to 12 of 12 sessions (83.33% – 100.00% >= 75%)
                    if ($isAtRisk) {
                        $status = ($sessionNum % 2 === 0 || $sessionNum === 11)
                            ? AttendanceStatus::Absent
                            : AttendanceStatus::Present;
                    } else {
                        $mod = ($studentIdx + $sessionNum + $secIdx) % 12;
                        $status = match (true) {
                            $mod === 0 => AttendanceStatus::Absent,
                            $mod === 1 => AttendanceStatus::Late,
                            $mod === 2 && $sessionNum === 6 => AttendanceStatus::Leave,
                            default => AttendanceStatus::Present,
                        };
                    }

                    $attendanceRows[] = [
                        'class_session_id' => $classSession->id,
                        'student_id' => $student->id,
                        'marked_by' => $teacherId,
                        'status' => $status->value,
                        'remarks' => $status === AttendanceStatus::Late ? 'Arrived 10 minutes after roll call' : null,
                        'marked_at' => $markedFormatted,
                        'created_at' => $nowFormatted,
                        'updated_at' => $nowFormatted,
                    ];
                }

                Attendance::query()->upsert(
                    $attendanceRows,
                    ['class_session_id', 'student_id'],
                    ['marked_by', 'status', 'remarks', 'marked_at', 'updated_at'],
                );

                // Batch-seed initial immutable audit records for any newly created attendance rows.
                $sessionAttendances = Attendance::query()
                    ->where('class_session_id', $classSession->id)
                    ->get(['id', 'student_id', 'status']);

                $existingAuditAttendanceIds = AttendanceAudit::query()
                    ->whereIn('attendance_id', $sessionAttendances->pluck('id'))
                    ->pluck('attendance_id')
                    ->flip();

                $auditRows = [];
                foreach ($sessionAttendances as $att) {
                    if ($existingAuditAttendanceIds->has($att->id)) {
                        continue;
                    }

                    $auditRows[] = [
                        'attendance_id' => $att->id,
                        'changed_by' => $teacherId,
                        'action' => AttendanceAuditAction::Created->value,
                        'old_status' => null,
                        'new_status' => $att->status->value,
                        'reason' => null,
                        'ip_address' => '127.0.0.1',
                        'created_at' => $markedFormatted,
                    ];

                    if ($secIdx === 0 && $sessionNum === 3 && $att->student_id === $students[0]->id) {
                        $auditRows[] = [
                            'attendance_id' => $att->id,
                            'changed_by' => $admin->id,
                            'action' => AttendanceAuditAction::AdminOverride->value,
                            'old_status' => AttendanceStatus::Absent->value,
                            'new_status' => $att->status->value,
                            'reason' => 'Verified university programming competition participation letter.',
                            'ip_address' => '127.0.0.1',
                            'created_at' => $markedTimestamp->copy()->addDays(2)->toDateTimeString(),
                        ];
                    }
                }

                if ($auditRows !== []) {
                    AttendanceAudit::query()->insert($auditRows);
                }
            }

            // Seed sample Leave Requests (Pending, Approved, Rejected) on the first 3 sections.
            if ($secIdx < 3 && count($enrolledStudents) >= 3) {
                $firstStudent = $enrolledStudents[0]['model'];
                $secondStudent = $enrolledStudents[1]['model'];
                $thirdStudent = $enrolledStudents[2]['model'];

                LeaveRequest::query()->updateOrCreate(
                    [
                        'student_id' => $firstStudent->id,
                        'section_id' => $section->id,
                        'from_date' => now()->addDays(2)->toDateString(),
                    ],
                    [
                        'to_date' => now()->addDays(3)->toDateString(),
                        'reason' => 'Scheduled dental surgery with hospital slip attached for verification.',
                        'status' => LeaveRequestStatus::Pending,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                        'review_remarks' => null,
                    ],
                );

                LeaveRequest::query()->updateOrCreate(
                    [
                        'student_id' => $secondStudent->id,
                        'section_id' => $section->id,
                        'from_date' => now()->subDays(18)->toDateString(),
                    ],
                    [
                        'to_date' => now()->subDays(18)->toDateString(),
                        'reason' => 'Represented the department at the Inter-University Hackathon.',
                        'status' => LeaveRequestStatus::Approved,
                        'reviewed_by' => $teacherId,
                        'reviewed_at' => now()->subDays(17),
                        'review_remarks' => 'Approved per Head of Department nomination letter.',
                    ],
                );

                LeaveRequest::query()->updateOrCreate(
                    [
                        'student_id' => $thirdStudent->id,
                        'section_id' => $section->id,
                        'from_date' => now()->subDays(9)->toDateString(),
                    ],
                    [
                        'to_date' => now()->subDays(8)->toDateString(),
                        'reason' => 'Personal out-of-city travel request during mid-semester lab.',
                        'status' => LeaveRequestStatus::Rejected,
                        'reviewed_by' => $teacherId,
                        'reviewed_at' => now()->subDays(8),
                        'review_remarks' => 'Non-emergency travel cannot be excused on graded lab days.',
                    ],
                );
            }
        }
    }
}
