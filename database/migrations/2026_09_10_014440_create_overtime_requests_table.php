<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Overtime asked for by an employee and decided by their supervisor.
 *
 * The window is stored as two timestamps rather than a date plus two clock
 * times: overtime that runs to 1 AM belongs to the shift that started the
 * evening before, and a pair of H:i columns cannot say so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->timestamp('started_at');
            $table->timestamp('ended_at');
            $table->decimal('hours', 5, 2);
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            // Payroll bookkeeping, not a second approval: HR ticks approved
            // overtime off once it has been handed to payroll, so the same
            // hours are not paid twice.
            $table->timestamp('payroll_processed_at')->nullable();
            $table->foreignId('payroll_processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'work_date']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_requests');
    }
};
