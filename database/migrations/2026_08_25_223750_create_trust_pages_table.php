<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The heading and opening paragraph of the public Security, Reliability &
 * Compliance page.
 *
 * A single row rather than a key/value settings bag, for the same reason
 * company_profiles is one: there is exactly one of this page, and two named
 * columns read better than two lookups. The row is written here so the page
 * is complete the moment the migration runs on a new deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trust_pages', function (Blueprint $table) {
            $table->id();
            $table->string('heading');
            $table->text('intro')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('trust_pages')->insert([
            'heading' => config('trust.page.heading'),
            'intro' => config('trust.page.intro'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('trust_pages');
    }
};
