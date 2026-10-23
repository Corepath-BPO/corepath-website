<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A suspension is recorded by bracket (1-3 days, 4-5 days, 1-3 weeks,
     * 1 month) instead of an exact day count. Existing day counts are carried
     * into their bracket; suspension_days stays until a later push drops it.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->string('suspension_length')->nullable()->after('suspension_days');
        });

        DB::table('disciplinary_records')
            ->whereNotNull('suspension_days')
            ->update(['suspension_length' => DB::raw("CASE
                WHEN suspension_days <= 3 THEN '1_3_days'
                WHEN suspension_days <= 5 THEN '4_5_days'
                WHEN suspension_days <= 21 THEN '1_3_weeks'
                ELSE '1_month'
            END")]);
    }

    public function down(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn('suspension_length');
        });
    }
};
