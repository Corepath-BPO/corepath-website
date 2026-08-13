<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who has read which announcement.
 *
 * Without this the header bell can only count announcements that exist, so the
 * badge is a number nobody can ever clear -- one posted in June is still on the
 * bell in August. A row here is written the moment someone opens an
 * announcement, and it doubles as the answer to "has everyone seen this yet?".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');

            // Reading twice is not reading twice.
            $table->unique(['announcement_id', 'user_id']);
            // The unread count reads exactly this: one user's rows.
            $table->index('user_id');
        });

        // The feed runs on every authenticated page and now counts unread as
        // well, so the published list it starts from should not be a scan.
        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['is_published', 'is_pinned', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex(['is_published', 'is_pinned', 'created_at']);
        });

        Schema::dropIfExists('announcement_reads');
    }
};
