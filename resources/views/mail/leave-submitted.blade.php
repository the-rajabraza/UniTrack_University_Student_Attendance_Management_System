@extends('mail.layouts.base')

@section('heading', 'New Student Leave Request')
@section('badge_label', 'Pending Review')
@section('badge_bg', '#78350F')
@section('badge_color', '#FEF3C7')

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:1.3;color:#F8FAFC;">
        New Leave Request Submitted
    </h1>

    <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#CBD5E1;">
        Hello <strong style="color:#F8FAFC;">{{ $teacherName }}</strong>,
        a student in your assigned section <strong style="color:#F8FAFC;">{{ $courseCode }} · {{ $sectionName }}</strong> ({{ $courseTitle }}) has submitted a leave request awaiting your review.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0F172A;border:1px solid #334155;border-radius:12px;margin:0 0 22px 0;">
        <tr>
            <td style="padding:16px 20px;font-size:13px;line-height:1.7;color:#CBD5E1;">
                <strong style="color:#94A3B8;">Student:</strong> <strong style="color:#F8FAFC;">{{ $studentName }}</strong> (<span style="font-family:monospace;color:#60A5FA;">{{ $studentId }}</span>)<br>
                <strong style="color:#94A3B8;">Requested Dates:</strong> <span style="font-family:monospace;color:#F8FAFC;">{{ $fromDate }} – {{ $toDate }}</span> ({{ $dayCount }} {{ $dayCount === 1 ? 'day' : 'days' }})<br>
                <strong style="color:#94A3B8;">Reason:</strong> {{ $reason }}
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="border-radius:10px;background-color:#2563EB;">
                <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 22px;font-size:14px;font-weight:600;color:#FFFFFF;text-decoration:none;">
                    Open Leave Review Queue
                </a>
            </td>
        </tr>
    </table>
@endsection
