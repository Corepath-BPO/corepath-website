<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Half-day leave, and the days HR actually charged for it.
 *
 * `days` was an unsigned smallint, which is why a half day could not be filed
 * at all -- 0.5 stored as 0 and the leave deducted nothing. It becomes
 * decimal(6,2) to match every other leave figure (see 2026_08_10_212806).
 *
 * `charged_days` is separate from `days` on purpose: `days` is what the
 * employee filed and must keep saying so, while `charged_days` records what
 * the approver decided to draw from the balance -- four days charged on a
 * five-day leave because a holiday fell inside it. Null means nothing was
 * charged: still pending, disapproved, or approved without pay.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->decimal('days', 6, 2)->change();
            $table->string('day_portion')->default('whole_day')->after('end_date');
            $table->decimal('charged_days', 6, 2)->nullable()->after('days');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn(['day_portion', 'charged_days']);
            $table->unsignedSmallInteger('days')->change();
        });
    }
};
