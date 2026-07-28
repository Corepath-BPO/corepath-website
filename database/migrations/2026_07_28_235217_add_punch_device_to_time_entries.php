<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records what a punch was made on.
 *
 * Kept as three columns per end of the shift rather than one blob: the
 * normalised type is what a summary report groups by, so it has to be
 * queryable, while the label and IP are detail for a single timesheet.
 *
 * Nullable throughout, and no backfill -- every punch already on record was
 * made before this was captured, and inventing a device for it would put
 * fiction in an attendance record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->string('clock_in_device_type', 20)->nullable()->after('clock_in_at');
            $table->string('clock_in_device', 255)->nullable()->after('clock_in_device_type');
            $table->string('clock_in_ip', 45)->nullable()->after('clock_in_device');

            $table->string('clock_out_device_type', 20)->nullable()->after('clock_out_at');
            $table->string('clock_out_device', 255)->nullable()->after('clock_out_device_type');
            $table->string('clock_out_ip', 45)->nullable()->after('clock_out_device');

            // Summary reports group by device type over a date range.
            $table->index(['clock_in_device_type', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropIndex(['clock_in_device_type', 'work_date']);
            $table->dropColumn([
                'clock_in_device_type', 'clock_in_device', 'clock_in_ip',
                'clock_out_device_type', 'clock_out_device', 'clock_out_ip',
            ]);
        });
    }
};
