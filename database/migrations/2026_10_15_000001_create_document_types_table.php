<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * HR's checklist sheet, then the five upload categories the enum had, so
     * every existing upload keeps its label. Seeded here rather than in a
     * seeder because production needs the rows and only migrations run there.
     *
     * @var list<array{0: string, 1: bool}>
     */
    private const TYPES = [
        ['Job Application', true],
        ['TOR', true],
        ['Resume', true],
        ['Employment Agreement', true],
        ['NDA', true],
        ['NSA', true],
        ['Drug Test', true],
        ['Professional License', true],
        ['National Police Clearance', true],
        ['PSA Birth Certificate', true],
        ['Marriage Contract', true],
        ['Diploma', false],
        ['Certificate', false],
        ['Photo', false],
        ['Eligibility', false],
        ['Other', false],
    ];

    public function up(): void
    {
        Schema::create('document_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('document_types')->insert(array_map(
            fn (array $type, int $index): array => [
                'name' => $type[0],
                'is_required' => $type[1],
                'sort_order' => ($index + 1) * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            self::TYPES,
            array_keys(self::TYPES),
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('document_types');
    }
};
