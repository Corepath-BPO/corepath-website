<?php

use App\Models\Employee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_work_experiences', function (Blueprint $table): void {
            $table->id();
            $table->foreignIdFor(Employee::class)->constrained()->cascadeOnDelete();
            $table->date('date_from');
            $table->date('date_to')->nullable();
            $table->boolean('is_current')->default(false);
            $table->string('position_title');
            $table->string('organization');
            $table->decimal('monthly_salary', 10, 2)->nullable();
            $table->string('salary_grade_step')->nullable();
            $table->string('appointment_status')->nullable(); // AppointmentStatus
            $table->boolean('is_government_service')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_work_experiences');
    }
};
