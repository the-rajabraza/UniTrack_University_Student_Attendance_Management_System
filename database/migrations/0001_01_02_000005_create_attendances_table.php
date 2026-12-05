<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates `attendances` storing per-student statuses (`present`, `absent`, `late`, `leave`) per session.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_session_id')
                ->constrained('class_sessions')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('marked_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('status', 20);
            $table->string('remarks', 255)->nullable();
            $table->timestamp('marked_at')->useCurrent();
            $table->timestamps();

            $table->unique(['class_session_id', 'student_id'], 'uq_attendances_session_student');
            $table->index(['student_id', 'status'], 'idx_attendances_student_status');
            $table->index(['class_session_id', 'status'], 'idx_attendances_session_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
