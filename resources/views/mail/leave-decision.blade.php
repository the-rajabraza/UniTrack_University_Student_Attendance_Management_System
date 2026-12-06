@extends('mail.layouts.base')

@section('heading', 'Leave Request ' . $statusWord)
@section('badge_label', $statusWord)
@section('badge_bg', $isApproved ? '#064E3B' : '#881337')
@section('badge_color', $isApproved ? '#D1FAE5' : '#FFE4E6')

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:20px;line-height:1.3;color:#F8FAFC;">
        Leave Request {{ $statusWord }}
    </h1>

    <p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#CBD5E1;">
        Hello <strong style="color:#F8FAFC;">{{ $studentName }}</strong>,
        your leave request for <strong style="color:#F8FAFC;">{{ $courseCode }} — {{ $courseTitle }}</strong> (Section {{ $sectionName }}) has been <strong style="color:{{ $isApproved ? '#6EE7B7' : '#FDA4AF' }};">{{ strtolower($statusWord) }}</strong> by <strong style="color:#F8FAFC;">{{ $reviewerName }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#0F172A;border:1px solid #334155;border-radius:12px;margin:0 0 22px 0;">
        <tr>
            <td style="padding:16px 20px;font-size:13px;line-height:1.7;color:#CBD5E1;">
                <strong style="color:#94A3B8;">Leave Dates:</strong> <span style="font-family:monospace;color:#F8FAFC;">{{ $fromDate }} – {{ $toDate }}</span><br>
                <strong style="color:#94A3B8;">Decision:</strong> <strong style="color:{{ $isApproved ? '#6EE7B7' : '#FDA4AF' }};">{{ $statusWord }}</strong><br>
                @if ($reviewRemarks)
                    <strong style="color:#94A3B8;">Reviewer Remarks:</strong> {{ $reviewRemarks }}<br>
                @endif
                @if ($isApproved)
                    <strong style="color:#93C5FD;">Attendance Sync:</strong>
                    @if ($syncedSessionsCount > 0)
                        {{ $syncedSessionsCount }} existing class session{{ $syncedSessionsCount === 1 ? '' : 's' }} updated to Excused Leave (100% credit).
                    @else
                        Approved leave will automatically pre-select as Excused Leave on matching sessions.
                    @endif
                @endif
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0">
        <tr>
            <td style="border-radius:10px;background-color:#2563EB;">
                <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 22px;font-size:14px;font-weight:600;color:#FFFFFF;text-decoration:none;">
                    View My Leave Requests
                </a>
            </td>
        </tr>
    </table>
@endsection
