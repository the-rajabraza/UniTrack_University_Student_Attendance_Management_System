<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\StoreClassSessionRequest;
use App\Http\Requests\Attendance\UpdateClassSessionRequest;
use App\Models\ClassSession;
use App\Models\Section;
use App\Services\Attendance\ClassSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Teacher controller for assigned sections and lecture/lab session scheduling.
 */
final class ClassSessionController extends Controller
{
    public function __construct(
        private readonly ClassSessionService $classSessionService,
    ) {}

    public function index(Request $request): View
    {
        $semesterId = $request->filled('semester_id') ? $request->integer('semester_id') : null;
        $overview = $this->classSessionService->getTeacherSectionsOverview($request->user()->id, $semesterId);

        return view('teacher.sessions.index', [
            ...$overview,
            'selectedSemesterId' => $semesterId,
        ]);
    }

    public function showSection(Section $section): View
    {
        $this->authorize('view', $section);

        $detail = $this->classSessionService->getSectionDetailWithTimeline($section);

        return view('teacher.sessions.show-section', $detail);
    }

    public function create(Section $section): View
    {
        $this->authorize('create', [ClassSession::class, $section]);

        $section->loadMissing(['course', 'semester']);

        return view('teacher.sessions.create', [
            'section' => $section,
            'defaults' => $this->classSessionService->getDefaultSlotForSection($section),
        ]);
    }

    public function store(StoreClassSessionRequest $request, Section $section): RedirectResponse
    {
        $this->authorize('create', [ClassSession::class, $section]);

        try {
            $session = $this->classSessionService->create($section, $request->validated(), $request->user());
        } catch (InvalidDomainTransitionException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        if ($request->input('save_mode') === 'schedule_only') {
            return redirect()
                ->route('teacher.sections.show', $section)
                ->with('success', sprintf('Class session scheduled for %s at %s.', $session->session_date->format('M j, Y'), substr((string) $session->start_time, 0, 5)));
        }

        return redirect()
            ->route('teacher.sessions.attendance.edit', $session)
            ->with('success', 'Class session created — ready to mark attendance.');
    }

    public function edit(ClassSession $session): View
    {
        $this->authorize('update', $session);

        $session = $this->classSessionService->loadSessionContext($session);

        return view('teacher.sessions.edit', [
            'session' => $session,
            'section' => $session->section,
            'minDate' => $session->section->semester->start_date->toDateString(),
            'maxDate' => $session->section->semester->end_date->toDateString(),
        ]);
    }

    public function update(UpdateClassSessionRequest $request, ClassSession $session): RedirectResponse
    {
        $this->authorize('update', $session);

        try {
            $updated = $this->classSessionService->update($session, $request->validated(), $request->user());
        } catch (InvalidDomainTransitionException|AttendanceEditWindowExpiredException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('teacher.sections.show', $updated->section_id)
            ->with('success', 'Class session details updated.');
    }

    public function destroy(Request $request, ClassSession $session): RedirectResponse
    {
        $this->authorize('update', $session);

        $sectionId = $session->section_id;

        try {
            $this->classSessionService->delete($session, $request->user());
        } catch (InvalidDomainTransitionException|AttendanceEditWindowExpiredException $exception) {
            return back()->with('warning', $exception->getMessage());
        }

        return redirect()
            ->route('teacher.sections.show', $sectionId)
            ->with('success', 'Unmarked class session deleted.');
    }
}
