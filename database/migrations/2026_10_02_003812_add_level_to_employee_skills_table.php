<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How strong a skill is, 1 to 5, for the profile's dots. Null for skills
 * nobody has rated -- those print without dots rather than as zero.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_skills', function (Blueprint $table) {
            $table->unsignedTinyInteger('level')->nullable()->after('value');
        });
    }

    public function down(): void
    {
        Schema::table('employee_skills', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
