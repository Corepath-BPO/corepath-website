<?php

use App\Support\CompetencyCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Swap the original six competencies for the nine on COS's review form.
 *
 * Deleting a definition does not touch an appraisal already written against
 * it: every appraisal carries its own copy of the name and weight, and the
 * foreign key nulls rather than cascades.
 *
 * Drafts nobody has touched yet -- no rating from HR, no self-assessment --
 * are re-snapshotted onto the new nine, so the half in progress is appraised
 * on the new form without HR deleting and reopening each one. A draft that
 * already carries a rating keeps the set it was rated on; replacing it would
 * throw that work away.
 */
return new class extends Migration
{
    public function up(): void
    {
        // A fresh install has nothing to replace, and CompetencySeeder gives
        // it the nine. Inserting them here too would hand every test database
        // a list it did not ask for.
        if (DB::table('competencies')->doesntExist()) {
            return;
        }

        $now = now();

        $author = DB::table('users')
            ->where('is_admin', true)
            ->whereJsonContains('module_access', 'hr')
            ->value('id')
            ?? DB::table('users')->where('is_admin', true)->value('id');

        DB::transaction(function () use ($now, $author): void {
            DB::table('competencies')->delete();

            foreach (CompetencyCatalog::behavioral() as $competency) {
                DB::table('competencies')->insert([
                    'name' => $competency['name'],
                    'description' => $competency['description'],
                    'indicators' => json_encode($competency['indicators']),
                    'levels' => json_encode($competency['levels']),
                    'weight' => $competency['weight'],
                    'created_by' => $author,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $definitions = DB::table('competencies')->orderBy('id')->get();

            $untouched = DB::table('performance_evaluations')
                ->where('status', 'draft')
                ->whereNull('self_assessed_at')
                ->whereNotExists(function ($query): void {
                    $query->select(DB::raw(1))
                        ->from('evaluation_competencies')
                        ->whereColumn('evaluation_competencies.performance_evaluation_id', 'performance_evaluations.id')
                        ->where(function ($rated): void {
                            $rated->whereNotNull('rating')->orWhereNotNull('self_rating');
                        });
                })
                ->pluck('id');

            foreach ($untouched as $evaluationId) {
                DB::table('evaluation_competencies')->where('performance_evaluation_id', $evaluationId)->delete();

                foreach ($definitions as $definition) {
                    DB::table('evaluation_competencies')->insert([
                        'performance_evaluation_id' => $evaluationId,
                        'competency_id' => $definition->id,
                        'competency_name' => $definition->name,
                        'competency_weight' => $definition->weight,
                        'indicators' => $definition->indicators,
                        'levels' => $definition->levels,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }

    /**
     * Not reversed. The original six were seed data, and putting them back
     * would orphan whatever has been rated on the nine since.
     */
    public function down(): void
    {
        //
    }
};
