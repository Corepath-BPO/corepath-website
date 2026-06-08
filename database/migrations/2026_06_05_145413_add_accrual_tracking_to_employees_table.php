<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('leave_accrued_ytd', 5, 1)->default(0)->after('leave_balance');
            $table->unsignedSmallInteger('leave_accrual_year')->nullable()->after('leave_accrued_ytd');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['leave_accrued_ytd', 'leave_accrual_year']);
        });
    }
};
