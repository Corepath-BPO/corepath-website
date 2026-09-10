<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the shift said before a correction was applied.
 *
 * Approving writes the requested punches straight onto the shift, so until now
 * the moment of approval destroyed the only copy of what was being corrected:
 * the queue's "on record" column is read live from the entry, and reads back
 * the approved times the instant they land. A timesheet that can be rewritten
 * without keeping what it used to say is not an audit trail, and payroll
 * disputes are argued precisely over the version that was replaced.
 *
 * Captured at approval rather than at filing: what matters is what the
 * approval actually overwrote, which is not necessarily what the shift said
 * when the employee asked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_change_requests', function (Blueprint $table) {
            $table->timestamp('previous_clock_in_at')->nullable()->after('requested_clock_out_at');
            $table->timestamp('previous_meal_break_start_at')->nullable()->after('previous_clock_in_at');
            $table->timestamp('previous_meal_break_end_at')->nullable()->after('previous_meal_break_start_at');
            $table->timestamp('previous_clock_out_at')->nullable()->after('previous_meal_break_end_at');
            $table->unsignedInteger('previous_worked_minutes')->nullable()->after('previous_clock_out_at');
            // Four null punches mean two different things -- "this approval
            // created the shift, there was nothing to replace" and "this was
            // approved before any of it was kept" -- and only a separate
            // stamp tells them apart. Rows decided before this migration
            // therefore stay honestly blank rather than claiming an empty
            // shift preceded them.
            $table->timestamp('previous_captured_at')->nullable()->after('previous_worked_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_change_requests', function (Blueprint $table) {
            $table->dropColumn([
                'previous_clock_in_at',
                'previous_meal_break_start_at',
                'previous_meal_break_end_at',
                'previous_clock_out_at',
                'previous_worked_minutes',
                'previous_captured_at',
            ]);
        });
    }
};
