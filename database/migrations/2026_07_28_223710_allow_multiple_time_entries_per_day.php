<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per user per day was too strict. Overtime and emergency call-ins mean
 * a staff member can work more than one shift in a calendar day, and the unique
 * key made the second punch-in impossible.
 *
 * A row is a shift now, not a day. The plain index replacing the unique key
 * keeps the per-user/per-day lookups the reports rely on fast.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'work_date']);
            $table->index(['user_id', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'work_date']);
            $table->unique(['user_id', 'work_date']);
        });
    }
};
