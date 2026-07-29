<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The date an employee left.
     *
     * employment_status already records *that* someone is inactive or
     * terminated, but never *when* -- so departures could not be placed on a
     * timeline at all. Nullable, and deliberately left null for anyone already
     * inactive: their leaving date is not recoverable, and back-filling it
     * with today's would invent a quarter's worth of departures.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->date('separated_on')->nullable()->after('employment_status');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('separated_on');
        });
    }
};
