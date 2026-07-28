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
    /**
     * Order matters, and only on MySQL.
     *
     * MySQL satisfies the user_id foreign key from the leftmost prefix of an
     * index, and the unique key is the only index covering it. Dropping it
     * first fails with errno 1553 -- "needed in a foreign key constraint".
     * SQLite has no such rule, so this passes in tests either way; the
     * replacement index therefore has to be created before the unique one
     * goes, leaving the constraint covered at every point.
     */
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->index(['user_id', 'work_date']);
        });

        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'work_date']);
        });
    }

    public function down(): void
    {
        // Mirrored: restore the unique key before dropping the plain index, or
        // the same foreign key blocks the drop on the way back.
        Schema::table('time_entries', function (Blueprint $table) {
            $table->unique(['user_id', 'work_date']);
        });

        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'work_date']);
        });
    }
};
