<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_requests', function (Blueprint $table): void {
            // Why the supervisor backs the request, read by Inventory before
            // they decide what to issue.
            $table->text('endorsement_note')->nullable()->after('endorsed_at');
        });
    }

    public function down(): void
    {
        Schema::table('asset_requests', function (Blueprint $table): void {
            $table->dropColumn('endorsement_note');
        });
    }
};
