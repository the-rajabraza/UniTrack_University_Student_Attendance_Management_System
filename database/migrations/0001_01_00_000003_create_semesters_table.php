<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the normalized `semesters` academic calendar table.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 20)->unique('uq_semesters_code');
            $table->string('name', 80)->unique('uq_semesters_name');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('upcoming');
            $table->boolean('is_current')->default(false);
            $table->timestamps();

            $table->index(['status', 'is_current'], 'idx_semesters_status_current');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('semesters');
    }
};
