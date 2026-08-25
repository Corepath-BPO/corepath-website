<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every run of the readiness assessment and the savings calculator.
 *
 * Recorded without asking who is running it: gating a ten-question assessment
 * behind an email is the fastest way to stop people finishing it. What this
 * buys instead is the shape of the traffic -- if most visitors land in the
 * "Nearly Ready" band, that is who the sales copy should be written for.
 *
 * A run becomes attributable in two ways: the visitor asks for their results
 * by email, or they go on to book a consultation, at which point the run is
 * linked to the lead it produced.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_usages', function (Blueprint $table) {
            $table->id();
            // Handed back to the browser so the same run can be updated as
            // answers change, and claimed later by a consultation submission.
            $table->uuid('token')->unique();
            $table->string('tool')->index();

            // Promoted out of the payload so the queue can sort and average on
            // them without unpacking JSON on every row.
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('band')->nullable()->index();
            $table->decimal('estimated_annual_savings', 12, 2)->nullable();

            /** @var array<string, mixed> Everything the visitor entered or answered. */
            $table->json('results');

            $table->foreignId('consultation_id')->nullable()->constrained('contact_requests')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_usages');
    }
};
