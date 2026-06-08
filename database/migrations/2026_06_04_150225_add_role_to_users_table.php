<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('staff')->after('is_admin');
            $table->boolean('must_change_password')->default(false)->after('role');
            $table->timestamp('onboarded_at')->nullable()->after('must_change_password');
        });

        DB::table('users')->where('is_admin', true)->update([
            'role' => 'admin',
            'onboarded_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'must_change_password', 'onboarded_at']);
        });
    }
};
