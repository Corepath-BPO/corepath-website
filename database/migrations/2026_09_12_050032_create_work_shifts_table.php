<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The schedules a punch can be measured against.
     *
     * Until now nothing said when a shift was meant to start, so lateness and
     * undertime could not be reported at all. A shift is wall-clock times
     * rather than a duration: an employee is late against a start time, not
     * against a length.
     */
    public function up(): void
    {
        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->time('starts_at');
            // Earlier than or equal to starts_at means the shift ends the next
            // morning. A separate "overnight" flag would be a second source of
            // truth that could disagree with the times themselves.
            $table->time('ends_at');
            $table->unsignedSmallInteger('break_minutes')->default(60);
            // Retired rather than deleted: a shift that has judged a punch
            // must stay resolvable, or every old day loses its schedule.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_shifts');
    }
};
