<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A spotlight may be a YouTube video alone. Without a graphic of its own,
 * the public card uses the video's YouTube thumbnail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spotlights', function (Blueprint $table): void {
            $table->string('image_path')->nullable()->change();
            $table->string('thumb_path')->nullable()->change();
            $table->unsignedInteger('thumb_width')->nullable()->change();
            $table->unsignedInteger('thumb_height')->nullable()->change();
        });
    }

    /**
     * Only reversible while every spotlight still has a graphic: a video-only
     * row would break the NOT NULL columns.
     */
    public function down(): void
    {
        Schema::table('spotlights', function (Blueprint $table): void {
            $table->string('image_path')->nullable(false)->change();
            $table->string('thumb_path')->nullable(false)->change();
            $table->unsignedInteger('thumb_width')->nullable(false)->change();
            $table->unsignedInteger('thumb_height')->nullable(false)->change();
        });
    }
};
