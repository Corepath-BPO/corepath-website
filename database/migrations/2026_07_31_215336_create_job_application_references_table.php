<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Professional references. The form asks for at least two but does not cap
     * them, hence a table rather than reference_1 / reference_2 columns.
     */
    public function up(): void
    {
        Schema::create('job_application_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_application_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship');
            $table->string('company')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            // Preserves the order the applicant listed them in; without it the
            // admin view reorders references on every query.
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();

            $table->index('job_application_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_application_references');
    }
};
