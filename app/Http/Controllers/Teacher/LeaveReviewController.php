<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Enums\LeaveRequestStatus;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\DecideLeaveRequest;
use App\Models\LeaveRequest;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Teacher controller for reviewing pending leave requests across assigned sections
 * and triggering atomic attendance synchronization on approval.
 */
final class LeaveReviewController extends Controller
{
    public function __construct(
        private readonly LeaveRequestService $leaveService,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->string('status')->trim()->toString() ?: LeaveRequestStatus::Pending->value,
            'section_id' => $request->filled('section_id') ? $request->integer('section_id') : null,
            'search' => $request->string('search')->trim()->toString() ?: null,
        ];

        $queue = $this->leaveService->getReviewQueueForTeacher($request->user()->id, $filters);

        return view('teacher.leaves.index', [
            ...$queue,
            'filters' => $filters,
            'indexRouteName' => 'teacher.leaves.index',
            'decideRouteName' => 'teacher.leaves.decide',
            'portalHeading' => 'Leave Review Queue',
            'portalSubtitle' => 'Approve or reject student leave requests for your assigned sections. Approved leaves automatically sync to attendance.',
        ]);
    }

    public function decide(DecideLeaveRequest $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->authorize('review', $leaveRequest);

        try {
            $result = $this->leaveService->decide($leaveRequest, $request->toDto(), $request->user());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $leave = $result['leave'];
        $synced = $result['syncedSessionsCount'];

        $message = $leave->status === LeaveRequestStatus::Approved
            ? sprintf(
                'Leave request for %s approved (%d matching class session(s) synchronized to Excused Leave).',
                $leave->student->name,
                $synced,
            )
            : sprintf('Leave request for %s has been rejected.', $leave->student->name);

        return redirect()
            ->route('teacher.leaves.index', ['status' => 'pending'])
            ->with('success', $message);
    }
}
