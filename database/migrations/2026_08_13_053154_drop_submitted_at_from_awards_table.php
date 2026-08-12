<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the hand-off step from the Wall of Fame.
 *
 * An award was written by HR, sent, and then published by whoever manages the
 * site -- three states for a decision HR was already making. Now there is one
 * switch: public or not. is_published is the only truth, and both HR and the
 * site managers can turn it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('awards', function (Blueprint $table) {
            $table->dropColumn('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('awards', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('consent_confirmed');
        });
    }
};
