<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether this employee must complete the onboarding wizard and certify
     * their 201 File.
     *
     * New hires do. Everyone already on the books when this shipped does not:
     * their records predate the declaration, and retroactively demanding a
     * certification would either lock existing staff out of the app or record
     * consent to wording they were never onboarded against.
     *
     * Their files still become read-only -- changes go through a request
     * either way -- they simply are not made to certify.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('declaration_required')->default(true)->after('file_submitted_at');
        });

        // Existing rows only. The column default keeps new hires at true.
        DB::table('employees')->update(['declaration_required' => false]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('declaration_required');
        });
    }
};
