<?php

namespace Database\Seeders;

use App\Models\Competency;
use App\Models\User;
use App\Support\CompetencyCatalog;
use Illuminate\Database\Seeder;

/**
 * The company-wide list everyone is appraised on: the nine behavioural
 * competencies on COS's semi-annual review form. See CompetencyCatalog, which
 * the migration that introduced them on a live install reads as well.
 */
class CompetencySeeder extends Seeder
{
    public function run(): void
    {
        if (Competency::exists()) {
            $this->command?->info('Competencies: already defined, leaving them alone.');

            return;
        }

        $author = User::query()
            ->where('is_admin', true)
            ->whereJsonContains('module_access', 'hr')
            ->first()
            ?? User::query()->where('is_admin', true)->first();

        $competencies = CompetencyCatalog::behavioral();

        foreach ($competencies as $competency) {
            Competency::create([
                ...$competency,
                'created_by' => $author?->id,
            ]);
        }

        $this->command?->info('Competencies: '.count($competencies).' seeded.');
    }
}
