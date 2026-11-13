<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An optional YouTube video for a spotlight. The graphic stays the card on
 * the public page; when a video is set, opening the card plays it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spotlights', function (Blueprint $table): void {
            $table->string('video_url')->nullable()->after('thumb_height');
        });
    }

    public function down(): void
    {
        Schema::table('spotlights', function (Blueprint $table): void {
            $table->dropColumn('video_url');
        });
    }
};
