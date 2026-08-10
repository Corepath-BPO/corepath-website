<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store work experience periods as a month and year.
     *
     * Education dropped to a bare year because nobody knows the day they
     * started college. A job is remembered more sharply than that -- people
     * say "March 2018" without hesitating -- but not to the day, and asking
     * for one invited a guess that the 201 File then printed as fact.
     *
     * The columns stay DATE and every value is pinned to the first of its
     * month, so the day carries no information and nothing renders it. Sorting
     * and range comparisons keep working as they always did.
     */
    public function up(): void
    {
        if ($this->storedAsYear()) {
            $this->restoreDateColumnsFromYears();
        }

        // Pin every day to the first of its month. Days already recorded were
        // never reliable, and leaving them would make two entries in the same
        // month sort against each other on a figure nobody entered on purpose.
        DB::table('employee_work_experiences')->update([
            'date_from' => DB::raw("DATE_FORMAT(date_from, '%Y-%m-01')"),
        ]);

        DB::table('employee_work_experiences')->whereNotNull('date_to')->update([
            'date_to' => DB::raw("DATE_FORMAT(date_to, '%Y-%m-01')"),
        ]);
    }

    /**
     * Whether an earlier run of this work left the periods as bare years.
     *
     * A year-only version of this change shipped in the same batch and was
     * replaced by this one. Anyone who ran it before it was replaced has
     * smallint columns rather than dates, and needs converting rather than
     * normalising. The month is not recoverable for them -- it was discarded
     * when the year was taken -- so those rows land in January.
     */
    private function storedAsYear(): bool
    {
        return Schema::getColumnType('employee_work_experiences', 'date_from') !== 'date';
    }

    private function restoreDateColumnsFromYears(): void
    {
        Schema::table('employee_work_experiences', function (Blueprint $table) {
            $table->date('date_from_date')->nullable()->after('employee_id');
            $table->date('date_to_date')->nullable()->after('date_from_date');
        });

        foreach (DB::table('employee_work_experiences')->select('id', 'date_from', 'date_to')->get() as $row) {
            DB::table('employee_work_experiences')->where('id', $row->id)->update([
                'date_from_date' => $row->date_from ? $row->date_from.'-01-01' : null,
                'date_to_date' => $row->date_to ? $row->date_to.'-01-01' : null,
            ]);
        }

        Schema::table('employee_work_experiences', function (Blueprint $table) {
            $table->dropColumn(['date_from', 'date_to']);
        });

        Schema::table('employee_work_experiences', function (Blueprint $table) {
            $table->renameColumn('date_from_date', 'date_from');
            $table->renameColumn('date_to_date', 'date_to');
        });

        Schema::table('employee_work_experiences', function (Blueprint $table) {
            $table->date('date_from')->nullable(false)->change();
        });
    }

    /**
     * Nothing to undo. The columns are the shape they always were, and the
     * discarded days cannot be recovered to put back.
     */
    public function down(): void {}
};
