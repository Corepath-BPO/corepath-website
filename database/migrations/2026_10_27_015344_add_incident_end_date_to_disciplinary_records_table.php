<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An incident can run over several days ("October 1–15, 2026" on a Notice
     * to Explain). incident_date stays the first day; the last day is optional,
     * so every existing record reads as the single day it always was.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->date('incident_end_date')->nullable()->after('incident_date');
        });
    }

    public function down(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn('incident_end_date');
        });
    }
};
