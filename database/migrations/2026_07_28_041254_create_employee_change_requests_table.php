<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Requests from staff to have their 201 File corrected.
     *
     * A submitted 201 File is read-only for the employee, so this is how a
     * correction gets asked for. HR makes the edit themselves; this table is
     * the record of what was asked, by whom, and what was done about it.
     */
    public function up(): void
    {
        Schema::create('employee_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Employee::class)->constrained()->cascadeOnDelete();
            // Usually the employee, but an admin may raise one on their behalf.
            $table->foreignIdFor(User::class, 'requested_by')->constrained('users')->cascadeOnDelete();
            // Which part of the file it concerns, so HR can route it without
            // reading the whole message.
            $table->string('section')->nullable();
            $table->text('body');
            // Supporting evidence -- proof of billing, a marriage certificate.
            // Private disk: these are personal documents.
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('status')->default('pending');
            $table->foreignIdFor(User::class, 'reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_change_requests');
    }
};
