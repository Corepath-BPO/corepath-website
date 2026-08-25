<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The position's job description as a document, beside the one HR types out.
 *
 * The same pairing employees already have: a role often arrives as a signed or
 * formatted PDF that nobody wants to retype, and either form is enough on its
 * own. This is the template every employee in the position inherits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->string('job_description_path')->nullable()->after('job_description');
            $table->string('job_description_name')->nullable()->after('job_description_path');
            $table->timestamp('job_description_uploaded_at')->nullable()->after('job_description_name');
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn([
                'job_description_path',
                'job_description_name',
                'job_description_uploaded_at',
            ]);
        });
    }
};
