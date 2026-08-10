<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Store training and voluntary work periods as a month and year.
     *
     * Work experience made this move already, for the same reason: asking for
     * the day a seminar ran or a stretch of volunteering began invites a guess,
     * and the 201 File then prints that guess as though it were fact. Both
     * sections are answered from memory years later, so both stop at the month.
     *
     * The columns stay DATE and every value is pinned to the first of its
     * month, so the day carries no information and nothing renders it. Sorting
     * and range comparisons keep working as they always did.
     */
    public function up(): void
    {
        foreach (['employee_trainings', 'employee_voluntary_works'] as $table) {
            // Both columns are nullable here, unlike work experience, so
            // neither update can assume a value is present.
            foreach (['date_from', 'date_to'] as $column) {
                DB::table($table)->whereNotNull($column)->update([
                    $column => DB::raw("DATE_FORMAT({$column}, '%Y-%m-01')"),
                ]);
            }
        }
    }

    /**
     * Nothing to undo. The columns are the shape they always were, and the
     * discarded days cannot be recovered to put back.
     */
    public function down(): void {}
};
