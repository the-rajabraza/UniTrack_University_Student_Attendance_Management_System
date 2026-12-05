<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eloquent model representing a scheduled lecture or lab session for a section.
 *
 * `marked_at` anchors the configurable 24-hour teacher attendance edit window.
 */
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'section_id',
        'created_by',
        'session_date',
        'start_time',
        'end_time',
        'topic',
        'marked_at',
        'is_locked',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'marked_at' => 'datetime',
            'is_locked' => 'boolean',
        ];
    }

    /**
     * Parent course section holding this session.
     *
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * Teacher or Administrator who created this session.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Per-student attendance records captured for this session.
     *
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Calculate the exact timestamp when the teacher edit window closes.
     *
     * Anchored to `marked_at` once initial attendance is recorded, falling back
     * to `created_at` before the first submission.
     */
    public function editWindowExpiresAt(): CarbonInterface
    {
        $anchor = $this->marked_at ?? $this->created_at ?? now();
        $windowHours = (int) config('unitrack.teacher_edit_window_hours', 24);

        return $anchor->copy()->addHours($windowHours);
    }

    /**
     * Determine whether an assigned teacher may currently mark or edit this session.
     *
     * Compares at whole-second granularity to match MySQL `TIMESTAMP` column precision.
     * Returns false immediately if manually locked by an Administrator or once
     * the 24-hour window has elapsed.
     */
    public function isWithinEditWindow(?CarbonInterface $at = null): bool
    {
        if ($this->is_locked) {
            return false;
        }

        $evaluationPoint = ($at ?? now())->copy()->startOfSecond();
        $expiresAt = $this->editWindowExpiresAt()->copy()->startOfSecond();

        return $evaluationPoint->lessThanOrEqualTo($expiresAt);
    }
}
