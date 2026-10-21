<?php

use App\Models\Employee;
use App\Models\EmployeeTraining;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Certificates filed against a Learning & Development row. A training can
 * carry several (a certificate of completion, one per module).
 *
 * employee_id is kept beside the training so the 201 File history can log
 * the upload like any other change to the file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_training_certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Employee::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(EmployeeTraining::class)->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_training_certificates');
    }
};
