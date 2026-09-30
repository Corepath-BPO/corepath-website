<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who a learning material is for. No rows in either table means everyone;
 * rows narrow it to staff in those departments or those people, either one.
 *
 * Departments are stored rather than expanded into people, so someone who
 * moves department follows their new department's materials.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_material_department', function (Blueprint $table) {
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->primary(['learning_material_id', 'department_id']);
        });

        Schema::create('learning_material_employee', function (Blueprint $table) {
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->primary(['learning_material_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_material_employee');
        Schema::dropIfExists('learning_material_department');
    }
};
