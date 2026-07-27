<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether an uncertified 201 File withholds the rest of the app.
     *
     * Separate from declaration_required, because the two questions are
     * genuinely different:
     *
     *   declaration_required   -- must this person accept the declaration?
     *   declaration_blocks_app -- and until they do, are they locked out?
     *
     * A new hire is blocked: certifying is part of joining, and there is no
     * work for them to interrupt. Staff who were already employed when the
     * declaration was introduced are not: withholding the time clock, leave,
     * and assets over a consent form would stop people doing their jobs. They
     * are prompted with a banner instead.
     *
     * Defaults false so nobody is locked out by accident; StaffController sets
     * it when inviting a new hire.
     */
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('declaration_blocks_app')->default(false)->after('declaration_required');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('declaration_blocks_app');
        });
    }
};
