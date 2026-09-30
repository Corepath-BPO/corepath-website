<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links on a learning material -- a video, a shared drive folder, anything
 * too big to upload or that lives elsewhere already.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_material_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_material_id')->constrained()->cascadeOnDelete();
            $table->string('label', 160);
            $table->string('url', 2048);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_material_links');
    }
};
