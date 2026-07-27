<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Require the 201 File declaration from everyone, not just new hires.
     *
     * An earlier migration exempted existing staff so that shipping the
     * declaration would not lock them out. The decision has since changed:
     * every employee should read the certification, the background-check
     * authorisation, and the data-privacy consent, and accept them -- an
     * unsigned 201 File is not much of a record.
     *
     * Written as a separate migration rather than by editing the earlier one,
     * which has already run: rewriting applied migrations makes environments
     * disagree about what was actually done.
     *
     * OPERATIONAL NOTE: after this runs, every employee who has not certified
     * is held on /my/201-file until they accept. They can still review and
     * complete their file first -- it stays editable until they submit -- but
     * they cannot reach the rest of the app before then. Tell staff before
     * deploying.
     */
    public function up(): void
    {
        DB::table('employees')
            // Anyone who already certified keeps their signature; asking again
            // would record a second acceptance for no reason.
            ->whereNull('file_submitted_at')
            ->update(['declaration_required' => true]);
    }

    /**
     * Returns the exemption, releasing anyone still holding at the gate.
     */
    public function down(): void
    {
        DB::table('employees')
            ->whereNull('file_submitted_at')
            ->update(['declaration_required' => false]);
    }
};
