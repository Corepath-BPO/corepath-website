<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_album_id')->constrained()->cascadeOnDelete();
            // Two derivatives of every upload. The grid loads thumb_path, and
            // path is only fetched when someone opens the lightbox -- an album
            // of sixty photos is a few hundred KB on arrival instead of tens
            // of megabytes.
            $table->string('path');
            $table->string('thumb_path');
            $table->string('caption')->nullable();
            // The stored dimensions of the thumbnail, so the grid can reserve
            // the right box before the image arrives. Without them every photo
            // that loads shoves the page around underneath the reader.
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            // Every read is "this album's photos, in the order HR arranged
            // them". The first of them is also the album's cover.
            $table->index(['gallery_album_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_images');
    }
};
