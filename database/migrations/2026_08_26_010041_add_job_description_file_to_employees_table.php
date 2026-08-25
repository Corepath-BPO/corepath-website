<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The job description as a document, beside the one HR types out.
 *
 * Some roles already have a signed or formatted job description that nobody
 * wants to retype into a rich text editor. Either form is enough on its own,
 * and an employee may have both -- the uploaded file being the signed copy of
 * what the typed sections say.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('job_description_path')->nullable()->after('job_description');
            $table->string('job_description_name')->nullable()->after('job_description_path');
            $table->timestamp('job_description_uploaded_at')->nullable()->after('job_description_name');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn([
                'job_description_path',
                'job_description_name',
                'job_description_uploaded_at',
            ]);
        });
    }
};
