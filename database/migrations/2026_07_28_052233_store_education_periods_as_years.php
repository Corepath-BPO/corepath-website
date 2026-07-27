<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store education periods as years rather than full dates.
     *
     * Nobody knows the day they started college, so asking for a date invited
     * a made-up one and printed it on the 201 File as though it were fact.
     *
     * Done through temporary columns so existing values are preserved: the
     * year is taken from each date, then the originals are dropped and the new
     * columns renamed into their place. Keeping the names means nothing else
     * that reads period_from/period_to has to change.
     */
    public function up(): void
    {
        Schema::table('employee_educations', function (Blueprint $table) {
            $table->smallInteger('period_from_year')->nullable()->after('degree_course');
            $table->smallInteger('period_to_year')->nullable()->after('period_from_year');
        });

        foreach (DB::table('employee_educations')->select('id', 'period_from', 'period_to')->get() as $row) {
            DB::table('employee_educations')->where('id', $row->id)->update([
                'period_from_year' => $row->period_from ? (int) substr((string) $row->period_from, 0, 4) : null,
                'period_to_year' => $row->period_to ? (int) substr((string) $row->period_to, 0, 4) : null,
            ]);
        }

        Schema::table('employee_educations', function (Blueprint $table) {
            $table->dropColumn(['period_from', 'period_to']);
        });

        Schema::table('employee_educations', function (Blueprint $table) {
            $table->renameColumn('period_from_year', 'period_from');
            $table->renameColumn('period_to_year', 'period_to');
        });
    }

    /**
     * Restores date columns, with each year becoming 1 January of that year --
     * the day was never recorded, so it cannot be recovered.
     */
    public function down(): void
    {
        Schema::table('employee_educations', function (Blueprint $table) {
            $table->date('period_from_date')->nullable()->after('degree_course');
            $table->date('period_to_date')->nullable()->after('period_from_date');
        });

        foreach (DB::table('employee_educations')->select('id', 'period_from', 'period_to')->get() as $row) {
            DB::table('employee_educations')->where('id', $row->id)->update([
                'period_from_date' => $row->period_from ? $row->period_from.'-01-01' : null,
                'period_to_date' => $row->period_to ? $row->period_to.'-01-01' : null,
            ]);
        }

        Schema::table('employee_educations', function (Blueprint $table) {
            $table->dropColumn(['period_from', 'period_to']);
        });

        Schema::table('employee_educations', function (Blueprint $table) {
            $table->renameColumn('period_from_date', 'period_from');
            $table->renameColumn('period_to_date', 'period_to');
        });
    }
};
