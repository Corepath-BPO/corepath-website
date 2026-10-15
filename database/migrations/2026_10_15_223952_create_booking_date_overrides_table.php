<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A specific date that replaces a host's weekly hours: different hours that
 * day, or none at all. Rows with no times mark the date as unavailable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_date_overrides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_host_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->timestamps();

            $table->index(['booking_host_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_date_overrides');
    }
};
