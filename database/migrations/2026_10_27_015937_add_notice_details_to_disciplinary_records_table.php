<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The sections of the company's Notice to Explain the record did not yet
     * hold: the control number, what the notice is based on, where it
     * happened, the probable violations and the probable penalty. All
     * optional, so every record filed before them stays valid.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->string('control_number', 50)->nullable()->after('employee_id');
            $table->json('evidence_sources')->nullable()->after('incident_end_date');
            $table->string('evidence_other')->nullable()->after('evidence_sources');
            $table->string('reference_details')->nullable()->after('evidence_other');
            $table->string('incident_location')->nullable()->after('reference_details');
            $table->json('probable_violations')->nullable()->after('suspension_length');
            $table->string('violation_other')->nullable()->after('probable_violations');
            $table->text('policy_provisions')->nullable()->after('violation_other');
            $table->string('probable_penalty')->nullable()->after('policy_provisions');
            $table->string('probable_penalty_detail')->nullable()->after('probable_penalty');
        });
    }

    public function down(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn([
                'control_number',
                'evidence_sources',
                'evidence_other',
                'reference_details',
                'incident_location',
                'probable_violations',
                'violation_other',
                'policy_provisions',
                'probable_penalty',
                'probable_penalty_detail',
            ]);
        });
    }
};
