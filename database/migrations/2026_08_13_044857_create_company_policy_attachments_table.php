<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files that belong to a policy -- the signed handbook PDF, a form to fill in.
 *
 * Stored on the private disk and streamed through a route, like 201 File
 * documents: a company handbook is internal, and a guessable public URL would
 * hand it to anyone who asked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_policy_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_policy_id')->constrained()->cascadeOnDelete();
            // A label to show instead of the upload's filename, which is
            // usually something like "scan_0012 (1).pdf".
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_policy_attachments');
    }
};
