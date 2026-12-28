<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The paid morning and afternoon breaks, beside the meal break.
 *
 * Corrections carry them too: approving one writes every punch it holds onto
 * the shift, so a correction without them would wipe the breaks it left out.
 */
return new class extends Migration
{
    private const PUNCHES = [
        'morning_break_start_at',
        'morning_break_end_at',
        'afternoon_break_start_at',
        'afternoon_break_end_at',
    ];

    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            foreach (self::PUNCHES as $punch) {
                $table->timestamp($punch)->nullable();
            }
        });

        Schema::table('attendance_change_requests', function (Blueprint $table) {
            foreach (['requested_', 'previous_'] as $prefix) {
                foreach (self::PUNCHES as $punch) {
                    $table->timestamp($prefix.$punch)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropColumn(self::PUNCHES);
        });

        Schema::table('attendance_change_requests', function (Blueprint $table) {
            $table->dropColumn([
                ...array_map(fn (string $punch): string => 'requested_'.$punch, self::PUNCHES),
                ...array_map(fn (string $punch): string => 'previous_'.$punch, self::PUNCHES),
            ]);
        });
    }
};
