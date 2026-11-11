<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which lead each CoreSched booking belongs to.
 *
 * A table rather than a column on the lead because CoreSched replaces a
 * rescheduled booking with a new one under a new uid, so one lead can hold
 * several. The sequence is the newest event taken for that booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('core_sched_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consultation_id')->constrained('contact_requests')->cascadeOnDelete();
            $table->string('uid')->unique();
            $table->unsignedInteger('sequence');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('core_sched_bookings');
    }
};
