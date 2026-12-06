<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\Attendance\AttendanceAuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thin Teacher controller for inspecting immutable attendance audits across assigned sections.
 */
final class AttendanceAuditController extends Controller
{
    public function __construct(
        private readonly AttendanceAuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'section_id' => $request->filled('section_id') ? $request->integer('section_id') : null,
            'action' => $request->string('action')->trim()->toString() ?: null,
            'search' => $request->string('search')->trim()->toString() ?: null,
            'date_from' => $this->validIsoDate($request->string('date_from')->trim()->toString()),
            'date_to' => $this->validIsoDate($request->string('date_to')->trim()->toString()),
        ];

        $data = $this->auditService->listForTeacher($request->user()->id, $filters);

        return view('audits.index', [
            ...$data,
            'filters' => $filters,
            'filterActionUrl' => route('teacher.audits.index'),
            'portalLabel' => 'My Sections Audit History',
        ]);
    }

    private function validIsoDate(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }
}
