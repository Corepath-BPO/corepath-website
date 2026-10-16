<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A record filed with the signed notice attached may leave the summary
     * blank: the document already says what happened.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->text('description')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('disciplinary_records')->whereNull('description')->update(['description' => '']);

        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->text('description')->nullable(false)->change();
        });
    }
};
