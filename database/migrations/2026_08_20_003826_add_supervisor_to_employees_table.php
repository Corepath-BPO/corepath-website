<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who signs off a staff member's leave.
 *
 * Points at users rather than employees: the person approving is often an
 * admin who has no employee record of their own, and the approval is a thing
 * an account does.
 *
 * Nullable on purpose. Staff placed with a client have no supervisor inside
 * CorePath, and for them the application goes to the admins as it always has.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('supervisor_id')
                ->nullable()
                ->after('position_id')
                ->constrained('users')
                // Nulled rather than cascaded: losing an employee because the
                // account that supervised them was deleted would be absurd.
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supervisor_id');
        });
    }
};
