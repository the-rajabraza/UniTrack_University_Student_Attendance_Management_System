<?php

declare(strict_types=1);

use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Services\Attendance\AttendanceCalculationService;

function makeCalculationService(?AttendanceRepositoryInterface $repo = null): AttendanceCalculationService
{
    return new AttendanceCalculationService(
        $repo ?? Mockery::mock(AttendanceRepositoryInterface::class),
    );
}

it('returns null percentage and zero shortage when total sessions is zero', function (): void {
    $summary = makeCalculationService()->summarizeFromCounts(
        presentCount: 0,
        lateCount: 0,
        leaveCount: 0,
        absentCount: 0,
    );

    expect($summary->totalSessions)->toBe(0)
        ->and($summary->creditedCount)->toBe(0)
        ->and($summary->percentage)->toBeNull()
        ->and($summary->isShortage)->toBeFalse()
        ->and($summary->classesNeededToRecover)->toBe(0)
        ->and($summary->safeAbsenceBuffer)->toBe(0)
        ->and($summary->formattedPercentage())->toBe('—');
});

it('evaluates 100%, exact 75.00% safe boundary, and 74.99% shortage boundary accurately', function (): void {
    $service = makeCalculationService();

    // 4 / 4 = 100.00% -> 1 safe absence buffer (4/5 = 80%, 4/6 = 66.67%)
    $perfect = $service->summarizeFromCounts(presentCount: 4, lateCount: 0, leaveCount: 0, absentCount: 0);
    expect($perfect->percentage)->toBe(100.0)
        ->and($perfect->isShortage)->toBeFalse()
        ->and($perfect->classesNeededToRecover)->toBe(0)
        ->and($perfect->safeAbsenceBuffer)->toBe(1)
        ->and($perfect->formattedPercentage())->toBe('100.00%');

    // 3 / 4 = 75.00% -> exact threshold (safe, 0 buffer, 0 needed)
    $exactBoundary = $service->summarizeFromCounts(presentCount: 3, lateCount: 0, leaveCount: 0, absentCount: 1);
    expect($exactBoundary->percentage)->toBe(75.0)
        ->and($exactBoundary->isShortage)->toBeFalse()
        ->and($exactBoundary->classesNeededToRecover)->toBe(0)
        ->and($exactBoundary->safeAbsenceBuffer)->toBe(0);

    // 7499 / 10000 = 74.99% -> strictly below 75.00% (shortage, needs 4 consecutive classes: 3*10000 - 4*7499 = 4)
    $justBelow = $service->summarizeFromCounts(presentCount: 7499, lateCount: 0, leaveCount: 0, absentCount: 2501);
    expect($justBelow->percentage)->toBe(74.99)
        ->and($justBelow->isShortage)->toBeTrue()
        ->and($justBelow->classesNeededToRecover)->toBe(4)
        ->and($justBelow->safeAbsenceBuffer)->toBe(0);
});

it('credits both Late and approved Leave favorably at 100% and respects config overrides', function (): void {
    $service = makeCalculationService();

    // 1 Present + 1 Late + 1 Leave + 1 Absent = 3 / 4 credited = 75.00%
    $mixed = $service->summarizeFromCounts(presentCount: 1, lateCount: 1, leaveCount: 1, absentCount: 1);
    expect($mixed->creditedCount)->toBe(3)
        ->and($mixed->percentage)->toBe(75.0)
        ->and($mixed->isShortage)->toBeFalse();

    // Toggling config flag dynamically changes credit weight without code edits
    config()->set('unitrack.late_counts_as_present', false);

    $strictLate = $service->summarizeFromCounts(presentCount: 1, lateCount: 1, leaveCount: 1, absentCount: 1);
    expect($strictLate->creditedCount)->toBe(2)
        ->and($strictLate->percentage)->toBe(50.0)
        ->and($strictLate->isShortage)->toBeTrue()
        ->and($strictLate->classesNeededToRecover)->toBe(4);

    config()->set('unitrack.late_counts_as_present', true);
});

it('computes exact consecutive recovery classes and safe absence buffers across ratios', function (): void {
    $service = makeCalculationService();

    // 2 / 3 = 66.67% -> needs 1 class (3/4 = 75.00%)
    $twoOfThree = $service->summarizeFromCounts(presentCount: 2, lateCount: 0, leaveCount: 0, absentCount: 1);
    expect($twoOfThree->percentage)->toBe(66.67)
        ->and($twoOfThree->isShortage)->toBeTrue()
        ->and($twoOfThree->classesNeededToRecover)->toBe(1);

    // 3 / 5 = 60.00% -> needs 3 classes (6/8 = 75.00%)
    $threeOfFive = $service->summarizeFromCounts(presentCount: 3, lateCount: 0, leaveCount: 0, absentCount: 2);
    expect($threeOfFive->percentage)->toBe(60.0)
        ->and($threeOfFive->isShortage)->toBeTrue()
        ->and($threeOfFive->classesNeededToRecover)->toBe(3);

    // 10 / 10 = 100.00% -> floor((40 - 30) / 3) = 3 safe absences (10/13 = 76.92%, 10/14 = 71.43%)
    $tenOfTen = $service->summarizeFromCounts(presentCount: 10, lateCount: 0, leaveCount: 0, absentCount: 0);
    expect($tenOfTen->safeAbsenceBuffer)->toBe(3);
});

it('delegates grouped student section summaries cleanly to AttendanceRepositoryInterface', function (): void {
    $mockRepo = Mockery::mock(AttendanceRepositoryInterface::class);
    $mockRepo->shouldReceive('getGroupedCountsForStudent')
        ->once()
        ->with(42, [101, 102])
        ->andReturn([
            101 => ['total' => 4, 'present' => 3, 'late' => 0, 'leave' => 0, 'absent' => 1],
        ]);

    $summaries = makeCalculationService($mockRepo)->summarizeSectionsForStudent(42, [101, 102]);

    expect($summaries)->toHaveKeys([101, 102])
        ->and($summaries[101]->percentage)->toBe(75.0)
        ->and($summaries[101]->isShortage)->toBeFalse()
        ->and($summaries[102]->totalSessions)->toBe(0)
        ->and($summaries[102]->percentage)->toBeNull()
        ->and($summaries[102]->isShortage)->toBeFalse();
});
