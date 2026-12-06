<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Models\LeaveRequest;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Student controller for submitting, tracking, and cancelling personal leave requests.
 */
final class StudentLeaveController extends Controller
{
    public function __construct(
        private readonly LeaveRequestService $leaveService,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->trim()->toString() ?: null;
        $overview = $this->leaveService->getStudentOverview($request->user()->id, $status);

        return view('student.leaves.index', [
            ...$overview,
            'selectedStatus' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', LeaveRequest::class);

        return view('student.leaves.create', $this->leaveService->getStudentCreatePayload($request->user()->id));
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $this->authorize('create', LeaveRequest::class);

        try {
            $leave = $this->leaveService->submit($request->toDto());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('student.leaves.index')
            ->with('success', sprintf(
                'Leave request submitted for %s (%s – %s). Awaiting instructor review.',
                $leave->section->course->code,
                $leave->from_date->format('M j'),
                $leave->to_date->format('M j, Y'),
            ));
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $this->authorize('cancel', $leaveRequest);

        try {
            $this->leaveService->cancel($leaveRequest, $request->user());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('student.leaves.index')
            ->with('success', 'Pending leave request cancelled.');
    }
}
