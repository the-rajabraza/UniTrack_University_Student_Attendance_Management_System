<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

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
 * Thin Administrator controller for overriding attendance on any session (even past
 * the 24-hour teacher window or when locked) with a mandatory immutable audit reason.
 */
final class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceMarkingService $markingService,
    ) {}

    public function edit(Request $request, ClassSession $session): View
    {
        $this->authorize('overrideAttendance', $session);

        $payload = $this->markingService->getMarkingSheetPayload($session);
        $payload['rosterRows'] = $this->mergeOldInputIntoRoster($payload['rosterRows'], $request->old('records'));

        return view('admin.attendance.override', $payload);
    }

    public function store(BulkMarkAttendanceRequest $request, ClassSession $session): RedirectResponse
    {
        $this->authorize('overrideAttendance', $session);

        try {
            $summary = $this->markingService->markSessionAttendance(
                session: $session,
                data: $request->toDto(),
                actor: $request->user(),
                forceAdminOverride: true,
            );
        } catch (AttendanceEditWindowExpiredException|InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $totalLogged = $summary['created'] + $summary['updated'];

        return redirect()
            ->route('admin.sections.show', $session->section_id)
            ->with('success', sprintf('Administrator override saved (%d audit record(s) logged).', $totalLogged));
    }

    /**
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
