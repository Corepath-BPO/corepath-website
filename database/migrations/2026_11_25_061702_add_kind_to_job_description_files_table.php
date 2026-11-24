<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tells an addendum apart from the documents it amends.
 *
 * Add-only with a default, so every file already uploaded stays a document
 * and containers still serving during the deploy keep inserting rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('job_description_files', 'kind')) {
            return;
        }

        Schema::table('job_description_files', function (Blueprint $table) {
            $table->string('kind')->default('document')->after('owner_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('job_description_files', 'kind')) {
            return;
        }

        Schema::table('job_description_files', function (Blueprint $table) {
            $table->dropColumn('kind');
        });
    }
};
