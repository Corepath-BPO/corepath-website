<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What HR's due-process tracker kept by hand. Stage, status, deadline and
     * days open are worked out from the dates already on the record, so only
     * what the record cannot tell is stored. All nullable: records filed
     * before this have none of it.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->date('reported_on')->nullable()->after('incident_end_date');
            $table->json('violation_types')->nullable()->after('policy_provisions');
            $table->date('hearing_on')->nullable()->after('effective_on');
            $table->boolean('procedurally_compliant')->nullable()->after('hearing_on');
        });
    }

    public function down(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn(['reported_on', 'violation_types', 'hearing_on', 'procedurally_compliant']);
        });
    }
};
