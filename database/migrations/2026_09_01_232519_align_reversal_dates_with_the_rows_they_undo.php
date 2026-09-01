<?php

use App\Enums\LeaveCreditType;
use App\Models\LeaveCredit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Move existing reversals onto the date of the row they undo.
     *
     * LeaveLedger dates a movement to today unless told otherwise, so the
     * fourteen corrections written on 2026-09-01 carry that date while the
     * accruals they reverse are dated 2026-09-30. Sorted by effective date --
     * which is how a history reads -- the reversal appears above the accrual
     * it reverses, and the two balance columns contradict each other.
     *
     * Only reversals move: a correction pointing at the leave credit it
     * undoes. A correction posted by hand belongs on the day HR made it.
     */
    public function up(): void
    {
        DB::table('leave_credits as reversal')
            ->join('leave_credits as source', 'source.id', '=', 'reversal.source_id')
            ->where('reversal.type', LeaveCreditType::Correction->value)
            ->where('reversal.source_type', LeaveCredit::class)
            ->update([
                'reversal.effective_date' => DB::raw('source.effective_date'),
            ]);
    }

    /**
     * Irreversible by design: the dates these rows used to carry were the day
     * the correction happened to run, which is not information worth keeping
     * a column to restore.
     */
    public function down(): void
    {
        //
    }
};
