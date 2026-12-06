<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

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
 * Thin Administrator controller for supervising and deciding student leave requests globally.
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

        $queue = $this->leaveService->getReviewQueueForAdmin($filters);

        return view('teacher.leaves.index', [
            ...$queue,
            'filters' => $filters,
            'indexRouteName' => 'admin.leaves.index',
            'decideRouteName' => 'admin.leaves.decide',
            'portalHeading' => 'University Leave Requests',
            'portalSubtitle' => 'Review pending leave requests across all sections with live student attendance visibility and automatic attendance sync.',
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
                'Leave request for %s approved (%d matching class session(s) synced to Excused Leave).',
                $leave->student->name,
                $synced,
            )
            : sprintf('Leave request for %s rejected.', $leave->student->name);

        return redirect()
            ->route('admin.leaves.index', ['status' => 'pending'])
            ->with('success', $message);
    }
}
