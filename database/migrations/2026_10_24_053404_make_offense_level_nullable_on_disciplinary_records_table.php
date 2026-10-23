<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Which offense" is now the disciplinary ladder itself (NTE through
     * termination, held in action), so new records no longer carry a 1st/2nd/
     * 3rd level. Older records keep theirs.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->string('offense_level')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('disciplinary_records')->whereNull('offense_level')->update(['offense_level' => 'first']);

        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->string('offense_level')->nullable(false)->change();
        });
    }
};
