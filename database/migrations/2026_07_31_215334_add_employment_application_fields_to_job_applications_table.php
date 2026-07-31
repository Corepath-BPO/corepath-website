<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Brings the stored application in line with the Electronic Employment
     * Application form. The new fields are nullable or default to false:
     * applications captured before the form existed have none of it, and
     * backfilling a legal declaration nobody actually made would be worse than
     * leaving it empty.
     */
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->string('source')->nullable()->after('job_posting_id');
            $table->string('source_detail')->nullable()->after('source');

            $table->text('current_address')->nullable()->after('phone');
            $table->string('preferred_contact')->nullable()->after('current_address');

            // Each declaration is stored separately rather than as a single
            // "accepted" flag: they authorise materially different things, and
            // if the form's wording changes we still need to know which
            // specific consent a given applicant gave.
            $table->boolean('certified_information_true')->default(false);
            $table->boolean('authorized_background_check')->default(false);
            $table->boolean('certified_documents_authentic')->default(false);
            $table->boolean('consented_to_communications')->default(false);
            $table->boolean('consented_to_data_privacy')->default(false);

            $table->string('signature_name')->nullable();
            $table->timestamp('signed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn([
                'source',
                'source_detail',
                'current_address',
                'preferred_contact',
                'certified_information_true',
                'authorized_background_check',
                'certified_documents_authentic',
                'consented_to_communications',
                'consented_to_data_privacy',
                'signature_name',
                'signed_at',
            ]);
        });
    }
};
