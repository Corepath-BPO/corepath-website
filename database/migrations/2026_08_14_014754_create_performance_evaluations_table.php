<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One semi-annual appraisal per employee per half-year.
 *
 * Sits above the monthly KPI reviews rather than replacing them: the half's
 * released monthly results are averaged in as one side of the score, and how
 * the person actually works -- the competencies -- is rated as the other. The
 * blend, the weights used, and the months counted are all stamped on the row
 * at release, because an appraisal somebody has signed must read the same in
 * two years as it did on the day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            // The half-year, pinned to 1 January or 1 July. Kept as a DATE so
            // sorting and range comparisons are untouched and the rest of the
            // date carries no information.
            $table->date('period');
            $table->string('status', 20);

            // The monthly side, snapshotted. kpi_weight records the split
            // actually used rather than reading config at display time:
            // changing the company's 60/40 next year must not restate an
            // appraisal already acknowledged.
            $table->decimal('kpi_average', 4, 2)->nullable();
            $table->decimal('kpi_weight', 5, 2)->default(0);
            // The month-by-month figures behind the average, for the screen.
            // JSON rather than a table because it is display-only and never
            // queried -- and because it keeps a released appraisal intact when
            // one of those monthly reviews is later deleted.
            $table->json('kpi_breakdown')->nullable();

            $table->decimal('competency_score', 4, 2)->nullable();
            $table->decimal('competency_weight', 5, 2)->default(0);
            $table->decimal('overall_score', 4, 2)->nullable();

            $table->string('recommendation', 30)->nullable();
            $table->text('overall_remarks')->nullable();
            $table->text('development_notes')->nullable();
            $table->text('training_needs')->nullable();

            $table->text('self_remarks')->nullable();
            // Null means they have not submitted. Never required: an employee
            // who stays silent must not be able to freeze the cycle.
            $table->timestamp('self_assessed_at')->nullable();

            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            // Set when the employee opens and confirms it. Null means they
            // have not, which is a thing HR needs to be able to see.
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            // One appraisal per person per half. Opening a half is a bulk
            // action over everybody, and this is what makes running it twice
            // harmless rather than duplicating the cycle.
            $table->unique(['employee_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_evaluations');
    }
};
