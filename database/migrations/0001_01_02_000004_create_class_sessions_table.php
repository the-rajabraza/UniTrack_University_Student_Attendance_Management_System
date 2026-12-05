<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates `class_sessions` representing scheduled lecture/lab instances for a section.
 *
 * `marked_at` anchors the 24-hour teacher attendance edit window.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('class_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id')
                ->constrained('sections')
                ->restrictOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->date('session_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('topic', 180)->nullable();
            $table->timestamp('marked_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['section_id', 'session_date', 'start_time'], 'uq_class_sessions_section_date_start');
            $table->index(['section_id', 'session_date'], 'idx_class_sessions_section_date');
            $table->index('session_date', 'idx_class_sessions_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
    }
};
