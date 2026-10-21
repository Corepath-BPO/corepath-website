<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Each spotlight gets an address of its own, so it can be shared and its
 * views counted. Set once at creation and never rewritten, so a link already
 * posted keeps working after the title is edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spotlights', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique()->after('title');
        });

        $taken = [];

        DB::table('spotlights')->orderBy('id')->each(function (object $spotlight) use (&$taken): void {
            $base = Str::slug($spotlight->title) ?: 'spotlight';
            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $taken, true)) {
                $slug = "{$base}-{$suffix}";
                $suffix++;
            }

            $taken[] = $slug;

            DB::table('spotlights')->where('id', $spotlight->id)->update(['slug' => $slug]);
        });
    }

    public function down(): void
    {
        Schema::table('spotlights', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }
};
