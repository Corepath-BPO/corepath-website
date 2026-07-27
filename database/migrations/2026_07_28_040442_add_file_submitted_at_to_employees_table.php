<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marks the 201 File as submitted, which locks it for the employee.
     *
     * Null means the file has never been submitted and is still being filled
     * in through onboarding. Once set, staff edit only through an approved
     * change request; admins are never blocked.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->timestamp('file_submitted_at')->nullable()->after('employment_status');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('file_submitted_at');
        });
    }
};
