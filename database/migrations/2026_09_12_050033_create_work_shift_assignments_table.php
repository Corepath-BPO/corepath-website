<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which shift an employee is on, and from when.
     *
     * Dated rather than a single column on the employee, because the schedule
     * changes -- the clocks go back and a 9 PM shift becomes a 10 PM one. A
     * column edited in place would re-judge every day already worked against
     * the new time, and last month's lateness would quietly change. A row per
     * change leaves October measured against October's shift forever.
     */
    public function up(): void
    {
        Schema::create('work_shift_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            // Restricted, not cascading: deleting a shift that has judged
            // punches would silently unschedule the days it judged.
            $table->foreignId('work_shift_id')->constrained()->restrictOnDelete();
            $table->date('effective_from');
            $table->timestamps();

            // One schedule per employee per day. Two rows on the same date
            // would make "which shift was in force" unanswerable.
            $table->unique(['employee_id', 'effective_from']);
            $table->index(['employee_id', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_shift_assignments');
    }
};
