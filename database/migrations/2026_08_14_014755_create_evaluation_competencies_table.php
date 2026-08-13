<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per competency within an appraisal, carrying both ratings.
 *
 * The name and weight are copied here rather than read back through
 * competency_id, and that duplication is the point. The competency list is
 * company-wide and standing, so reweighting one -- or retiring it -- would
 * otherwise restate every appraisal already scored against the old set.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_competencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_evaluation_id')->constrained()->cascadeOnDelete();
            // The definition this came from, kept for tracing one competency
            // across halves. Nulled rather than cascaded when it is retired:
            // the row stays readable because the snapshot below stands alone.
            $table->foreignId('competency_id')->nullable()->constrained()->nullOnDelete();
            $table->string('competency_name', 150);
            $table->decimal('competency_weight', 5, 2);
            // HR's official rating, 1-5. Null until scored.
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('remarks')->nullable();
            // The employee's own, entered before HR's and never overwritten by
            // it. Two opinions on one row is the whole point of asking.
            $table->unsignedTinyInteger('self_rating')->nullable();
            $table->text('self_remarks')->nullable();
            $table->timestamps();

            // A competency appears once in an appraisal. Nulls are exempt in
            // MySQL, so one may still hold several rows whose definitions were
            // later deleted.
            $table->unique(['performance_evaluation_id', 'competency_id'], 'eval_competency_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_competencies');
    }
};
