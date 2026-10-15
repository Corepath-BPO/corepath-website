<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A KPI measured outside CorePath.
 *
 * Some KPIs are scored by external apps rather than rated in the system. The
 * employee records the score that app gave them, on whatever scale it uses,
 * with the app's PDF report as the evidence HR reads it against.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kpi_scores', function (Blueprint $table): void {
            $table->decimal('external_score', 12, 2)->nullable()->after('self_remarks');
            $table->string('external_report_path')->nullable()->after('external_score');
            $table->string('external_report_name')->nullable()->after('external_report_path');
        });
    }

    public function down(): void
    {
        Schema::table('kpi_scores', function (Blueprint $table): void {
            $table->dropColumn(['external_score', 'external_report_path', 'external_report_name']);
        });
    }
};
