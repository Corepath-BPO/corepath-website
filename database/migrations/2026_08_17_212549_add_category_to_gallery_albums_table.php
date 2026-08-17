<?php

use App\Enums\GalleryCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Splits the albums between the two public pages that browse them.
 *
 * Everything already uploaded is culture, so the default backfills the
 * existing rows without a separate update -- there were no outreach albums
 * before this column existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->string('category', 20)
                ->default(GalleryCategory::Life->value)
                ->after('slug');

            // Each public index reads one category, published, newest event
            // first. The older two-column index no longer covers that.
            $table->index(['category', 'is_published', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::table('gallery_albums', function (Blueprint $table) {
            $table->dropIndex(['category', 'is_published', 'event_date']);
            $table->dropColumn('category');
        });
    }
};
