<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Bring credits dated after the day they were written back onto it.
     *
     * A credit is earned by working the month, so its date cannot be in the
     * future -- and yet the September 2026 run, firing before the fix that
     * taught it to pay for the month behind it, stamped every row 30
     * September. Three weeks later that date still had not arrived, and staff
     * reading their history saw movements dated to a day that has not
     * happened. The reversals inherited the same date when they were aligned
     * to the rows they undo.
     *
     * Matching on effective_date > DATE(created_at) picks out exactly those:
     * an accrual is normally dated the month end and posted the morning
     * after, so a correctly granted month is always dated before it was
     * written. Nothing correct is touched.
     */
    public function up(): void
    {
        DB::table('leave_credits')
            ->whereRaw('effective_date > DATE(created_at)')
            ->update(['effective_date' => DB::raw('DATE(created_at)')]);
    }

    public function down(): void
    {
        //
    }
};
