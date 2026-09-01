<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A staff member's request to draw pay early, and the decision on it.
     *
     * `user_id` is nullable and does not cascade. A cash advance is a money
     * record: it must outlive the account of whoever asked, the same reasoning
     * that made posts.user_id optional after an author leaving the company
     * would have deleted their articles. Removing an account on 2026-09-01
     * proved the point again, so this table never had the chance to get it
     * wrong.
     *
     * Repayment is deliberately not modelled. Recording a schedule the system
     * cannot verify against payroll invents a second source of truth that
     * drifts silently; the request and its decision are what this owns.
     */
    public function up(): void
    {
        Schema::create('cash_advances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->text('reason');
            $table->date('needed_on')->nullable();
            $table->string('status')->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_advances');
    }
};
