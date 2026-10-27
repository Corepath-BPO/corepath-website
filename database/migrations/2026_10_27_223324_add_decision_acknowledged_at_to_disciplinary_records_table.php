<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The second notice's receipt. Under the twin-notice rule the employee
     * acknowledges the Notice of Decision as well as the Notice to Explain;
     * acknowledged_at stays the first, this is the second.
     */
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->timestamp('decision_acknowledged_at')->nullable()->after('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn('decision_acknowledged_at');
        });
    }
};
