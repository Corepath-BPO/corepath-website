<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Key Performance Indicators, one row per measure.
 *
 * They lived as a paragraph of rich text inside the job_description JSON until
 * now, which reads fine and answers nothing: a score cannot point at a
 * sentence. These are standing definitions -- in force until changed -- so the
 * review module can write one score per KPI per month without anyone retyping
 * the targets every period.
 *
 * Held against the position rather than the person. Every agent on a queue is
 * measured the same way, and defining it once is the point.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            // Free text, not a number: a target is "95% CSAT" or "no more than
            // 2 escalations a month", and forcing those into one numeric column
            // would lose the half that says what is being counted.
            $table->string('target', 150)->nullable();
            // A percentage of the scorecard. Decimal rather than float because
            // a weighting that rounds is a score that argues, and 12.5% is a
            // real answer.
            $table->decimal('weight', 5, 2);
            // Who defined it, kept for the audit trail. Nulled rather than
            // cascaded if that account is later removed -- losing the KPI
            // because an HR admin left would be worse than losing the name.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Every read is "this position's KPIs".
            $table->index('position_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpis');
    }
};
