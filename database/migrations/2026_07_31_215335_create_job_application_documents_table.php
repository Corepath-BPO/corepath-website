<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional supporting documents. The resume is not stored here -- it is
     * required on every application and stays in job_applications.resume_path,
     * which the screening job and the admin download already read.
     */
    public function up(): void
    {
        Schema::create('job_application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('path');
            // Uploads are stored under a generated name, so the applicant's own
            // filename is kept for the admin list -- "PRC-license-2024.pdf"
            // tells a reviewer more than the hashed path does.
            $table->string('original_name');
            $table->unsignedInteger('size');
            $table->string('mime_type');
            $table->timestamps();

            $table->index(['job_application_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_application_documents');
    }
};
