<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The employee's receipt of each file HR puts on a record. Their own reply
     * files never need one.
     *
     * A file already on the record when the employee acknowledged it was in
     * the dialog they acknowledged, so it takes that date. Anything added
     * since is left for them to acknowledge.
     */
    public function up(): void
    {
        Schema::table('disciplinary_record_attachments', function (Blueprint $table) {
            $table->timestamp('acknowledged_at')->nullable()->after('size');
        });

        DB::table('disciplinary_record_attachments')
            ->join('disciplinary_records', 'disciplinary_records.id', '=', 'disciplinary_record_attachments.disciplinary_record_id')
            ->where('disciplinary_record_attachments.is_reply', false)
            ->whereNotNull('disciplinary_records.acknowledged_at')
            ->whereColumn('disciplinary_record_attachments.created_at', '<=', 'disciplinary_records.acknowledged_at')
            ->update(['disciplinary_record_attachments.acknowledged_at' => DB::raw('disciplinary_records.acknowledged_at')]);
    }

    public function down(): void
    {
        Schema::table('disciplinary_record_attachments', function (Blueprint $table) {
            $table->dropColumn('acknowledged_at');
        });
    }
};
