<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Development Assessment half of COS's revised review form.
 *
 * Beside the performance ratings, the form rates each of the nine
 * competencies a second time -- by the employee and by the supervisor -- on
 * the competency's own level names ("Drives accountability", "Thrives under
 * change"). The average of each set names the employee's professional level.
 * These ratings do not count toward the score.
 *
 * The form also names eight levels differently from the wording written for the
 * Dec 16 build. Those are renamed on the live definitions and on draft
 * snapshots, but only where the old wording is still there: a name HR has
 * already reworded on the Competencies page is theirs, and a released
 * appraisal reads what it was released with.
 */
return new class extends Migration
{
    /**
     * Competency name => [rating => [old wording, form's wording]].
     *
     * @var array<string, array<int, array{0: string, 1: string}>>
     */
    private const RENAMES = [
        'Reliability First' => [5 => ['Sets the standard for reliability', 'Creates accountability']],
        'Ownership & Accountability' => [3 => ['Works independently', 'Resolves issues']],
        'Client-Orientation' => [3 => ['Anticipates client needs', 'Anticipates needs']],
        'Continuous Improvement' => [4 => ['Delivers measurable improvements', 'Develops best practices']],
        'Collaboration' => [3 => ['Collaborates effectively', 'Facilitates teamwork']],
        'Problem-Solving' => [4 => ['Prevents recurring problems', 'Develops solutions']],
        'Communication' => [
            2 => ['Communicates clearly', 'Clear & professional'],
            4 => ['Influences through communication', 'Coaches others'],
        ],
    ];

    public function up(): void
    {
        Schema::table('evaluation_competencies', function (Blueprint $table): void {
            $table->unsignedTinyInteger('development_self_rating')->nullable()->after('self_remarks');
            $table->unsignedTinyInteger('development_rating')->nullable()->after('development_self_rating');
        });

        DB::transaction(function (): void {
            foreach (DB::table('competencies')->whereIn('name', array_keys(self::RENAMES))->get() as $row) {
                $this->rename('competencies', $row);
            }

            $drafts = DB::table('evaluation_competencies')
                ->join('performance_evaluations', 'performance_evaluations.id', '=', 'evaluation_competencies.performance_evaluation_id')
                ->where('performance_evaluations.status', 'draft')
                ->whereIn('evaluation_competencies.competency_name', array_keys(self::RENAMES))
                ->select('evaluation_competencies.id', 'evaluation_competencies.competency_name as name', 'evaluation_competencies.levels')
                ->get();

            foreach ($drafts as $row) {
                $this->rename('evaluation_competencies', $row);
            }
        });
    }

    public function down(): void
    {
        Schema::table('evaluation_competencies', function (Blueprint $table): void {
            $table->dropColumn(['development_self_rating', 'development_rating']);
        });
    }

    private function rename(string $table, object $row): void
    {
        $levels = json_decode((string) $row->levels, true);

        if (! is_array($levels) || count($levels) !== 5) {
            return;
        }

        $changed = false;

        foreach (self::RENAMES[$row->name] ?? [] as $rating => [$old, $new]) {
            if (($levels[$rating - 1] ?? null) === $old) {
                $levels[$rating - 1] = $new;
                $changed = true;
            }
        }

        if ($changed) {
            DB::table($table)->where('id', $row->id)->update(['levels' => json_encode(array_values($levels))]);
        }
    }
};
