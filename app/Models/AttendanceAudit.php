<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceAuditAction;
use App\Enums\AttendanceStatus;
use Database\Factories\AttendanceAuditFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Immutable append-only audit log entry tracking every attendance creation,
 * 24h teacher edit, approved leave sync, and administrator override.
 */
class AttendanceAudit extends Model
{
    /** @use HasFactory<AttendanceAuditFactory> */
    use HasFactory;

    /**
     * Audit rows are write-once and carry no `updated_at` column.
     */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'attendance_id',
        'changed_by',
        'action',
        'old_status',
        'new_status',
        'reason',
        'ip_address',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AttendanceAuditAction::class,
            'old_status' => AttendanceStatus::class,
            'new_status' => AttendanceStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Enforce strict append-only ledger immutability at the ORM lifecycle level.
     */
    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('AttendanceAudit records are immutable and cannot be updated.');
        });

        static::deleting(static function (): never {
            throw new LogicException('AttendanceAudit records are immutable and cannot be deleted.');
        });
    }

    /**
     * Target attendance row tracked by this audit entry.
     *
     * @return BelongsTo<Attendance, $this>
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * Teacher or Administrator who performed the audited action.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
