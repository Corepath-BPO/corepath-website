<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The conversation on an asset request between the person asking, their
 * supervisor, and Inventory.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_request_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_request_id')->constrained()->cascadeOnDelete();
            // Kept when an account is removed, so the thread still reads.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_request_comments');
    }
};
