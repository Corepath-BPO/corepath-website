<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Albums for the public "Life at CorePath" page.
 *
 * An album is the unit people actually browse -- a Christmas party, an office
 * fit-out, a team outing -- so photos hang off one of these rather than
 * forming a single undifferentiated wall.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_albums', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            // When the thing happened, which is not when it was uploaded.
            // Albums are ordered by this so a party posted late still lands in
            // the right place on the page.
            $table->date('event_date')->nullable();
            $table->boolean('is_published')->default(false);
            // Nulled rather than cascaded if the account is removed: losing the
            // album because the admin who made it left would be worse than
            // losing the attribution.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // The public index reads exactly this: published, newest event first.
            $table->index(['is_published', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_albums');
    }
};
