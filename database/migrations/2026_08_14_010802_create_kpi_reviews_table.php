<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One KPI review per employee per month.
 *
 * The parent of a month's scores, and the thing that carries the result. A
 * review moves draft -> released -> acknowledged: the employee self-assesses
 * while it is still a draft, HR scores alongside them, and only release shows
 * the employee what HR wrote.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            // The month, pinned to the first. Kept as a DATE so sorting and
            // range comparisons are untouched and the day simply carries no
            // information -- the same trade recorded in
            // App\Models\Concerns\RecordsAMonthLongPeriod, which cannot be
            // reused here because it is bound to date_from/date_to.
            $table->date('period');
            $table->string('status', 20);
            // The weighted average, stamped at release and never recomputed.
            // Reading it live would let an edit to a KPI's weight silently
            // restate a month somebody has already acknowledged.
            $table->decimal('overall_score', 4, 2)->nullable();
            $table->text('overall_remarks')->nullable();
            $table->text('self_remarks')->nullable();
            // Null means they have not submitted. Never required: an employee
            // who stays silent must not be able to freeze the month.
            $table->timestamp('self_assessed_at')->nullable();
            // Who scored it, kept for the audit trail. Nulled rather than
            // cascaded if that account is later removed -- losing the review
            // because an HR admin left would be worse than losing the name.
            $table->foreignId('scored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            // Set when the employee opens and confirms it. Null means they
            // have not, which is a thing HR needs to be able to see.
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            // One review per person per month. Opening a month is a bulk
            // action over every employee, and this is what makes running it
            // twice harmless rather than duplicating everybody's scorecard.
            $table->unique(['employee_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_reviews');
    }
};
