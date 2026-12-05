<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates `enrollments` joining students to course sections with shortage-email cooldown tracking.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')
                ->constrained('sections')
                ->restrictOnDelete();
            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('enrolled_at')->useCurrent();
            $table->timestamp('last_shortage_notified_at')->nullable();
            $table->timestamps();

            $table->unique(['section_id', 'student_id'], 'uq_enrollments_section_student');
            $table->index(['student_id', 'status'], 'idx_enrollments_student_status');
            $table->index(['section_id', 'status'], 'idx_enrollments_section_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
