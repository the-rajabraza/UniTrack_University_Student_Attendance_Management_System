@extends('mail.layouts.base')

@section('heading', 'Attendance Shortage Alert')
@section('badge_label', 'Below 75.00% Threshold')
@section('badge_bg', '#881337')
@section('badge_color', '#FFE4E6')

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:1.3;color:#F8FAFC;">
        Attendance Shortage Warning
    </h1>

    <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#CBD5E1;">
        Hello <strong style="color:#F8FAFC;">{{ $studentName }}</strong>@if ($studentId !== '') (<span style="font-family:monospace;color:#60A5FA;">{{ $studentId }}</span>)@endif,
        your attendance standing in <strong style="color:#F8FAFC;">{{ $courseCode }} — {{ $courseTitle }}</strong> (Section {{ $sectionName }}, {{ $semesterName }}) has dropped below the university minimum requirement of <strong style="color:#F8FAFC;">{{ $thresholdLabel }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0F172A;border:1px solid #334155;border-radius:12px;margin:0 0 20px 0;">
        <tr>
            <td style="padding:16px 20px;border-bottom:1px solid #1E293B;">
                <span style="display:block;font-size:11px;text-transform:uppercase;letter-spacing:0.06em;color:#94A3B8;">Current Standing</span>
                <span style="display:inline-block;margin-top:4px;font-size:24px;font-weight:700;font-family:monospace;color:#FDA4AF;">{{ $percentageLabel }}</span>
                <span style="font-size:12px;color:#94A3B8;margin-left:8px;">({{ $summary->creditedCount }} credited of {{ $summary->totalSessions }} marked session{{ $summary->totalSessions === 1 ? '' : 's' }})</span>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 20px;font-size:13px;color:#CBD5E1;line-height:1.6;">
                <strong style="color:#F8FAFC;">Breakdown:</strong>
                Present {{ $summary->presentCount }} &middot;
                Late {{ $summary->lateCount }} &middot;
                Excused Leave {{ $summary->leaveCount }} &middot;
                Absent {{ $summary->absentCount }}
                <br>
                <strong style="color:#93C5FD;">Recovery Guidance:</strong>
                Attend the next <strong style="color:#F8FAFC;font-family:monospace;">{{ $summary->classesNeededToRecover }}</strong> consecutive class{{ $summary->classesNeededToRecover === 1 ? '' : 'es' }} to return to {{ $thresholdLabel }}.
            </td>
        </tr>
    </table>

    <p style="margin:0 0 22px 0;font-size:13px;line-height:1.6;color:#94A3B8;">
        Instructor: <strong style="color:#E2E8F0;">{{ $instructorName }}</strong>. If any recent absence was for an approved medical or official reason, submit a leave request from your Student Portal.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="border-radius:10px;background-color:#2563EB;">
                <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 22px;font-size:14px;font-weight:600;color:#FFFFFF;text-decoration:none;">
                    View My Course Attendance
                </a>
            </td>
        </tr>
    </table>
@endsection
