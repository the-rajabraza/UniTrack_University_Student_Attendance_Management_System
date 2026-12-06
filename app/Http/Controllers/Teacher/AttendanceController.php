<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\BulkMarkAttendanceRequest;
use App\Models\ClassSession;
use App\Services\Attendance\AttendanceMarkingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Teacher controller for sub-60-second bulk section attendance marking
 * and 24-hour edit-window updates.
 */
final class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceMarkingService $markingService,
    ) {}

    public function edit(Request $request, ClassSession $session): View
    {
        $this->authorize('view', $session);

        $payload = $this->markingService->getMarkingSheetPayload($session);
        $payload['rosterRows'] = $this->mergeOldInputIntoRoster($payload['rosterRows'], $request->old('records'));

        return view('teacher.attendance.mark', $payload);
    }

    public function store(BulkMarkAttendanceRequest $request, ClassSession $session): RedirectResponse
    {
        $this->authorize('markAttendance', $session);

        try {
            $summary = $this->markingService->markSessionAttendance(
                session: $session,
                data: $request->toDto(),
                actor: $request->user(),
            );
        } catch (AttendanceEditWindowExpiredException|InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $message = $summary['created'] > 0
            ? sprintf('Recorded attendance for %d student(s). The 24-hour teacher edit window is now active.', $summary['created'])
            : sprintf('Attendance sheet saved (%d status change(s) logged to audit trail).', $summary['updated']);

        return redirect()
            ->route('teacher.sections.show', $session->section_id)
            ->with('success', $message);
    }

    /**
     * Preserve unsaved status taps if validation redirects back with errors.
     *
     * @param  list<array<string, mixed>> $rosterRows
     * @return list<array<string, mixed>>
     */
    private function mergeOldInputIntoRoster(array $rosterRows, mixed $oldRecords): array
    {
        if (! is_array($oldRecords) || $oldRecords === []) {
            return $rosterRows;
        }

        $oldByStudent = [];
        foreach ($oldRecords as $item) {
            if (is_array($item) && isset($item['student_id'])) {
                $oldByStudent[(int) $item['student_id']] = $item;
            }
        }

        foreach ($rosterRows as $idx => $row) {
            $studentId = (int) $row['student_id'];
            if (isset($oldByStudent[$studentId])) {
                $rosterRows[$idx]['status'] = (string) ($oldByStudent[$studentId]['status'] ?? $row['status']);
                $rosterRows[$idx]['remarks'] = (string) ($oldByStudent[$studentId]['remarks'] ?? $row['remarks']);
            }
        }

        return $rosterRows;
    }
}
