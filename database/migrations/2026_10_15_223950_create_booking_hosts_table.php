<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The people who take consultation calls. Their Outlook calendar is found by
 * their CorePath email, so a host must have a mailbox in the company tenant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_hosts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // The zone their weekly hours are written in.
            $table->string('timezone', 64)->default('Asia/Manila');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_hosts');
    }
};
