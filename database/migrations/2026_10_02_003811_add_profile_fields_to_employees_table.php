<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Self-description for the employee profile: what they say about themselves,
 * not part of the declared 201 record, so the file's lock does not cover it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->text('about_me')->nullable();
            $table->string('personal_quote')->nullable();
            $table->json('interests')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['about_me', 'personal_quote', 'interests']);
        });
    }
};
