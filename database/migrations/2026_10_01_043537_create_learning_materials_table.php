<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Learning & Development library: one row per material HR publishes for
 * staff -- written text, uploaded files, links, or any mix of the three.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('learning_materials', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug')->unique();
            // Free text rather than an enum: HR invents categories as the
            // library grows, and a code change per category would stall it.
            $table->string('category', 80);
            $table->string('summary', 300)->nullable();
            $table->longText('body')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'category', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_materials');
    }
};
