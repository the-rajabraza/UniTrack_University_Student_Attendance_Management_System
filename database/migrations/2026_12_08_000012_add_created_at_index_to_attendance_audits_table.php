<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a composite `(created_at, id)` index on `attendance_audits` so global
 * reverse-chronological audit ledger pagination executes via backward index scan
 * without full-table filesort as the immutable ledger scales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_audits', static function (Blueprint $table): void {
            $table->index(['created_at', 'id'], 'idx_attendance_audits_created_id');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_audits', static function (Blueprint $table): void {
            $table->dropIndex('idx_attendance_audits_created_id');
        });
    }
};
