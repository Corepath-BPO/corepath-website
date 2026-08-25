<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The word in the page heading that is printed in the brand green.
 *
 * Every other public hero picks one word out in colour. This heading is
 * admin-editable, so which word gets it has to be editable too rather than
 * guessed at by the template.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trust_pages', function (Blueprint $table) {
            $table->string('heading_highlight')->nullable()->after('heading');
        });

        DB::table('trust_pages')->update([
            'heading_highlight' => config('trust.page.heading_highlight'),
        ]);
    }

    public function down(): void
    {
        Schema::table('trust_pages', function (Blueprint $table) {
            $table->dropColumn('heading_highlight');
        });
    }
};
