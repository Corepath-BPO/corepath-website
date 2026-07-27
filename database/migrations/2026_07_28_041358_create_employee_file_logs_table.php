<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * History of every change to a 201 File.
     *
     * The file is a declared record that HR edits on the employee's behalf, so
     * "who changed what, when" has to be answerable without reading backups.
     * Written automatically by the LogsFileHistory trait on each 201 model.
     */
    public function up(): void
    {
        Schema::create('employee_file_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Employee::class)->constrained()->cascadeOnDelete();
            // Null when a change came from a console command or a seeder
            // rather than a signed-in person.
            $table->foreignIdFor(User::class)->nullable()->constrained()->nullOnDelete();
            // Which part of the file, e.g. "Education" -- the model's short
            // name, so the log survives table renames.
            $table->string('section');
            $table->string('action');
            // Field => [before, after]. Only the attributes that actually
            // changed, so the log stays readable and small.
            $table->json('changes')->nullable();
            // Human label for the affected row, e.g. a school or employer
            // name, so a deleted record is still identifiable afterwards.
            $table->string('subject')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_file_logs');
    }
};
