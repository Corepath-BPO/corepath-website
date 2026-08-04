<?php

use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History of everything that happened to an application.
     *
     * Status is overwritten in place and sent email leaves the system for
     * good, so without this there is no way to answer "who rejected this
     * candidate, when, and were they told" once the record has moved on.
     */
    public function up(): void
    {
        Schema::create('job_application_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(JobApplication::class)->constrained()->cascadeOnDelete();
            // Null when the actor was the applicant themselves or a queued
            // job, rather than a signed-in reviewer.
            $table->foreignIdFor(User::class)->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            // Event-specific detail, e.g. the statuses either side of a change
            // and whether the applicant was emailed about it.
            $table->json('context')->nullable();
            $table->timestamps();

            $table->index(['job_application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_application_activities');
    }
};
