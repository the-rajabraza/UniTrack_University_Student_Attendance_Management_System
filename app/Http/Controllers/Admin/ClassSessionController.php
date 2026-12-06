<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\AttendanceEditWindowExpiredException;
use App\Exceptions\InvalidDomainTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\StoreClassSessionRequest;
use App\Models\ClassSession;
use App\Models\Section;
use App\Services\Attendance\ClassSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Administrator controller for scheduling sessions, locking/unlocking edit windows,
 * and removing unmarked sessions across any section.
 */
final class ClassSessionController extends Controller
{
    public function __construct(
        private readonly ClassSessionService $classSessionService,
    ) {}

    public function create(Section $section): View
    {
        $this->authorize('create', [ClassSession::class, $section]);

        $section->loadMissing(['course', 'semester', 'teacher']);

        return view('admin.sessions.create', [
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
                ->route('admin.sections.show', $section)
                ->with('success', sprintf('Class session scheduled for %s.', $session->session_date->format('M j, Y')));
        }

        return redirect()
            ->route('admin.sessions.attendance.edit', $session)
            ->with('success', 'Class session created — ready for attendance entry.');
    }

    public function toggleLock(ClassSession $session): RedirectResponse
    {
        $this->authorize('toggleLock', $session);

        $updated = $this->classSessionService->toggleLock($session);
        $label = $updated->is_locked ? 'locked against teacher edits' : 'unlocked for teacher edits (if within 24h)';

        return back()->with('success', sprintf('Session #%d is now %s.', $updated->id, $label));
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
            ->route('admin.sections.show', $sectionId)
            ->with('success', 'Unmarked class session deleted.');
    }
}
