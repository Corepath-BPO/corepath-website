<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One external app report for the whole month, with the total score it
 * shows, as the alternative to rating each KPI. The per-KPI columns on kpi_scores stay
 * so reports already submitted that way still display.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_reviews', function (Blueprint $table) {
            $table->decimal('external_score', 12, 2)->nullable()->after('self_remarks');
            $table->string('external_report_path')->nullable()->after('external_score');
            $table->string('external_report_name')->nullable()->after('external_report_path');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_reviews', function (Blueprint $table) {
            $table->dropColumn(['external_score', 'external_report_path', 'external_report_name']);
        });
    }
};
