<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The pillars of the public Security, Reliability & Compliance page --
 * confidentiality, screening, access control, continuity, and Philippine
 * employment compliance.
 *
 * The shipped defaults from config/trust.php are written in here rather than
 * left to a seeder: production runs migrations and nothing else, and a due
 * diligence page that deploys empty is worse than no page at all.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trust_sections', function (Blueprint $table) {
            $table->id();
            // Stable across edits, so a section can be matched back to the
            // default it came from when defaults are restored.
            $table->string('slug')->unique();
            $table->string('icon')->default('shield-check');
            $table->string('title');
            $table->text('summary')->nullable();
            /** @var list<string> The bullet points listed under the section. */
            $table->json('items');
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();

        DB::table('trust_sections')->insert(
            collect(config('trust.sections', []))
                ->values()
                ->map(fn (array $section, int $index): array => [
                    'slug' => $section['slug'],
                    'icon' => $section['icon'],
                    'title' => $section['title'],
                    'summary' => $section['summary'],
                    'items' => json_encode($section['items']),
                    'sort_order' => $index + 1,
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all(),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('trust_sections');
    }
};
