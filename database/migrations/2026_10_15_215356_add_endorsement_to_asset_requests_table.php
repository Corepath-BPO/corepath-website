<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_requests', function (Blueprint $table): void {
            $table->foreignId('endorsed_by_user_id')->nullable()->after('note')->constrained('users')->nullOnDelete();
            $table->timestamp('endorsed_at')->nullable()->after('endorsed_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('asset_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('endorsed_by_user_id');
            $table->dropColumn('endorsed_at');
        });
    }
};
