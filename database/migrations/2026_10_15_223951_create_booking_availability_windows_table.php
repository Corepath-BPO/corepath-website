<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A host's standing weekly hours, in the host's own time zone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_availability_windows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_host_id')->constrained()->cascadeOnDelete();
            // 0 = Sunday ... 6 = Saturday, as Carbon numbers them.
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->index(['booking_host_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_availability_windows');
    }
};
