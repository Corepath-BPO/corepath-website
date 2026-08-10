<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            // Applications submitted before this consent existed keep `false`:
            // nobody was shown the wording, so nobody agreed to it, and the
            // column has to read that way rather than silently defaulting on.
            $table->boolean('consented_to_drug_testing')
                ->default(false)
                ->after('consented_to_data_privacy');
        });
    }

    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn('consented_to_drug_testing');
        });
    }
};
