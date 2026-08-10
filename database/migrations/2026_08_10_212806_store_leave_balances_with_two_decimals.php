<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widen every leave figure from one decimal place to two.
 *
 * The monthly accrual is 10 days over 12 months -- 0.8333 a month. Accrual
 * chases a year-to-date target, so at one decimal place December still landed
 * on exactly 10.00; what broke was the month-to-month figure. Rounding the
 * target to 0.8, 1.7, 2.5, 3.3 ... made the differences between them alternate
 * 0.8, 0.9, 0.8, 0.8, 0.9, and staff reasonably asked why a policy that says
 * 0.83 a month credited them 0.9. Two places makes each month 0.83 or 0.84.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('leave_balance', 6, 2)->default(0)->change();
            $table->decimal('leave_accrued_ytd', 6, 2)->default(0)->change();
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->decimal('leave_balance_before', 6, 2)->nullable()->change();
            $table->decimal('leave_balance_after', 6, 2)->nullable()->change();
        });

        Schema::table('leave_monetizations', function (Blueprint $table) {
            // Cashing out a whole balance of 7.83 days could not be expressed
            // at one decimal place, so the request silently asked for 7.8.
            $table->decimal('days', 6, 2)->change();
            $table->decimal('leave_balance_before', 6, 2)->nullable()->change();
            $table->decimal('leave_balance_after', 6, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('leave_balance', 5, 1)->default(0)->change();
            $table->decimal('leave_accrued_ytd', 5, 1)->default(0)->change();
        });

        Schema::table('leave_requests', function (Blueprint $table) {
            $table->decimal('leave_balance_before', 5, 1)->nullable()->change();
            $table->decimal('leave_balance_after', 5, 1)->nullable()->change();
        });

        Schema::table('leave_monetizations', function (Blueprint $table) {
            $table->decimal('days', 5, 1)->change();
            $table->decimal('leave_balance_before', 5, 1)->nullable()->change();
            $table->decimal('leave_balance_after', 5, 1)->nullable()->change();
        });
    }
};
