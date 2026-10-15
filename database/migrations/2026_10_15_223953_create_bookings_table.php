<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A consultation call a client booked for themselves.
 *
 * Hangs off the lead it created, so the sales pipeline stays the one place a
 * prospect lives. Times are stored in the app's zone like every other column;
 * the client's own zone is kept only so emails can speak in it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consultation_id')->constrained('contact_requests')->cascadeOnDelete();
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('client_timezone', 64);
            $table->string('status')->default('confirmed');
            // Only the hash is kept: the raw token is the client's key to
            // reschedule or cancel and lives in their email alone.
            $table->string('manage_token_hash', 64)->unique();
            $table->string('outlook_event_id')->nullable();
            $table->text('join_url')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['host_user_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
