<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The leave credit ledger: one row per movement, credit or debit.
 *
 * employees.leave_balance stays as the running total because every screen
 * reads it, but a single overwritten number could not answer the only
 * questions anyone actually asks -- when did these credits arrive, who granted
 * them, and what took them away. Each row carries the balance either side of
 * the movement so the history reconciles even if the total is later corrected
 * by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            // Signed: positive earns credits, negative spends them.
            $table->decimal('days', 6, 2);
            $table->decimal('balance_before', 6, 2);
            $table->decimal('balance_after', 6, 2);
            // When the movement belongs to a period rather than to the moment
            // it was posted -- a February accrual entered late is still
            // February's.
            $table->date('effective_date');
            $table->string('note')->nullable();
            // The leave request or cash-out that caused it, so a deduction can
            // be traced back to the application it paid for.
            $table->nullableMorphs('source');
            // Nulled rather than cascaded if the account is later removed:
            // losing the credit history because an HR admin left would be
            // worse than losing the attribution.
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Every read is "this employee's ledger, newest first".
            $table->index(['employee_id', 'effective_date']);
        });

        $this->seedOpeningBalances();
    }

    /**
     * Give every existing balance a ledger row to start from.
     *
     * Without this the history opens mid-story: a staff member holding 8 days
     * would show no movements at all, and the running balance column on every
     * later row would disagree with the total on their record.
     */
    private function seedOpeningBalances(): void
    {
        $today = now()->toDateString();
        $timestamp = now()->toDateTimeString();

        DB::table('employees')
            ->where('leave_balance', '<>', 0)
            ->orderBy('id')
            ->chunk(200, function ($employees) use ($today, $timestamp): void {
                DB::table('leave_credits')->insert(
                    $employees->map(fn ($employee): array => [
                        'employee_id' => $employee->id,
                        'type' => 'opening',
                        'days' => $employee->leave_balance,
                        'balance_before' => 0,
                        'balance_after' => $employee->leave_balance,
                        'effective_date' => $today,
                        'note' => 'Balance carried over when credit history started',
                        'source_type' => null,
                        'source_id' => null,
                        'recorded_by' => null,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ])->all()
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_credits');
    }
};
