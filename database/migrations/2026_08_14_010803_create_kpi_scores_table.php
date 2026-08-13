<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per KPI within a month's review, carrying both ratings.
 *
 * The name, target and weight are copied here rather than read back through
 * kpi_id, and that duplication is the point. KPIs are standing definitions, so
 * retargeting one from "95% CSAT" to "97%" -- or deleting it outright -- would
 * otherwise silently restate every month already scored against the old one.
 * A review is evidence of what somebody was told at the time, and evidence
 * that rewrites itself is not evidence.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kpi_review_id')->constrained()->cascadeOnDelete();
            // The definition this came from, kept for tracing one KPI across
            // months. Nulled rather than cascaded when the KPI is retired: the
            // score stays readable because the snapshot below stands alone.
            $table->foreignId('kpi_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kpi_name', 150);
            $table->string('kpi_target', 150)->nullable();
            $table->decimal('kpi_weight', 5, 2);
            // HR's official rating, 1-5. Null until scored.
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('remarks')->nullable();
            // The employee's own, entered before HR's and never overwritten by
            // it. Two opinions on one row is the whole point of asking.
            $table->unsignedTinyInteger('self_rating')->nullable();
            $table->text('self_remarks')->nullable();
            $table->timestamps();

            // A KPI appears once in a review. Nulls are exempt in MySQL, so a
            // review may still hold several rows whose definitions were later
            // deleted.
            $table->unique(['kpi_review_id', 'kpi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_scores');
    }
};
