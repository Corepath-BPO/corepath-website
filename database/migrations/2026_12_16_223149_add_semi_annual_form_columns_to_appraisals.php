<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The semi-annual appraisal as COS reviews it on paper.
 *
 * The form scores in percentages and counts both behavioural assessments --
 * the employee's own and the supervisor's -- toward the result:
 *
 *   overall = KPI% x 75% + average(self%, supervisor%) x 25%
 *
 * Each figure is stamped as a percentage at release rather than derived from
 * the 1-5 columns on display. Two decimals of a 1-5 average lose the second
 * decimal of a percentage (3.84 is 76.80%, not the 76.85% the form shows), and
 * an appraisal somebody has signed must read to the hundredth what it read on
 * the day. The 1-5 columns stay: appraisals released before this keep only
 * those, and the payload converts them.
 *
 * Every competency also carries what it looks like (indicators) and a named
 * level for each rating, so "2" reads as "Consistent" on both sides of the
 * appraisal. Both are snapshotted onto the appraisal like the name and weight.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competencies', function (Blueprint $table): void {
            // The observable behaviours, one line each.
            $table->json('indicators')->nullable()->after('description');
            // Five labels, rating 1 first.
            $table->json('levels')->nullable()->after('indicators');
        });

        Schema::table('evaluation_competencies', function (Blueprint $table): void {
            $table->json('indicators')->nullable()->after('competency_weight');
            $table->json('levels')->nullable()->after('indicators');
        });

        Schema::table('performance_evaluations', function (Blueprint $table): void {
            $table->decimal('kpi_percent', 5, 2)->nullable()->after('kpi_breakdown');
            $table->decimal('self_competency_percent', 5, 2)->nullable()->after('competency_score');
            $table->decimal('supervisor_competency_percent', 5, 2)->nullable()->after('self_competency_percent');
            // The average of the two above, or the supervisor's alone when the
            // employee never self-assessed.
            $table->decimal('competency_percent', 5, 2)->nullable()->after('supervisor_competency_percent');
            $table->decimal('overall_percent', 5, 2)->nullable()->after('overall_score');
        });
    }

    public function down(): void
    {
        Schema::table('performance_evaluations', function (Blueprint $table): void {
            $table->dropColumn([
                'kpi_percent',
                'self_competency_percent',
                'supervisor_competency_percent',
                'competency_percent',
                'overall_percent',
            ]);
        });

        Schema::table('evaluation_competencies', function (Blueprint $table): void {
            $table->dropColumn(['indicators', 'levels']);
        });

        Schema::table('competencies', function (Blueprint $table): void {
            $table->dropColumn(['indicators', 'levels']);
        });
    }
};
