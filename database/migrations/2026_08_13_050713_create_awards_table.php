<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Wall of Fame: who the company recognised, and for what.
 *
 * HR writes an award; whoever manages the public site decides whether it
 * appears there. The two are separate columns because they are separate
 * decisions -- recognising someone internally does not put their face on the
 * internet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            // The staff record this honours, kept as a link for HR. Nulled if
            // the record goes: the award stands on the snapshot below.
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            // Snapshots taken when the award is written, so a later promotion
            // or a deleted record never rewrites history on a public page.
            // Also how a team or a departed colleague is honoured at all.
            $table->string('recipient_name');
            $table->string('recipient_title')->nullable();
            $table->string('type')->default('employee_of_the_month');
            // The award's name when the type is "other".
            $table->string('custom_title')->nullable();
            // Monthly awards use the first of the month; the label printed
            // publicly comes from the type, not from the day.
            $table->date('awarded_on');
            $table->text('citation')->nullable();
            // Uploaded for the award -- a ceremony shot. Falls back to the
            // recipient's staff photo when empty.
            $table->string('photo_path')->nullable();
            // HR confirms the recipient agreed to appear publicly. Publishing
            // is refused without it.
            $table->boolean('consent_confirmed')->default(false);
            // Handed to the site managers for publishing.
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // The public page reads exactly this: published, newest first.
            $table->index(['is_published', 'awarded_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('awards');
    }
};
