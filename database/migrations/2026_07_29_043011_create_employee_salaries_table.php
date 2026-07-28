<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Salary history, one row per change.
 *
 * A history rather than a column on employees: the current figure is the most
 * recent row, and keeping the record is the point -- progression and pay
 * equity cannot be answered from a single number that gets overwritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('effective_date');
            // decimal, never float: money that rounds is money that argues.
            $table->decimal('amount', 12, 2);
            $table->string('change_type', 20);
            $table->string('note')->nullable();
            // Who recorded it, kept for the audit trail. Nulled rather than
            // cascaded if that account is later removed -- losing the salary
            // record because an HR admin left would be worse than losing the
            // attribution.
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Every read is "this employee's history, newest first".
            $table->index(['employee_id', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salaries');
    }
};
