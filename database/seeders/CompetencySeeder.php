<?php

namespace Database\Seeders;

use App\Models\Competency;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The company-wide list everyone is appraised on.
 *
 * The first four are the core values the handbook already states -- see
 * CompanyPolicySeeder, which writes them into company_profiles.core_values.
 * Appraising people against the values the company publishes is the point of
 * having published them; a set invented here would quietly compete with the
 * one on the wall.
 *
 * Two job-behaviour competencies follow, so the set is not purely cultural.
 * The six total 100%.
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

        foreach ($this->competencies() as [$name, $weight, $description]) {
            Competency::create([
                'name' => $name,
                'weight' => $weight,
                'description' => $description,
                'created_by' => $author?->id,
            ]);
        }

        $this->command?->info('Competencies: '.count($this->competencies()).' seeded.');
    }

    /**
     * @return list<array{0: string, 1: int, 2: string}>
     */
    private function competencies(): array
    {
        return [
            ['Ownership', 20, 'Finishes what they start, and says so early when they cannot. Work does not go quiet.'],
            ['Candour', 15, 'Raises bad news fast and plainly, and is straight about what they do not know.'],
            ['Craft', 20, 'The work goes out the way they would want it delivered to them. Details are not left for somebody else.'],
            ['Respect', 15, 'Treats every role as one that makes another role possible. Disagreements stay professional.'],
            ['Job Knowledge', 15, 'Knows the systems, the accounts and the process well enough to work without being walked through it.'],
            ['Dependability', 15, 'Present, on time, and reachable. Commitments hold without needing to be chased.'],
        ];
    }
}
