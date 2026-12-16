<?php

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationStatus;
use App\Models\Competency;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use App\Support\EvaluationOpener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/**
 * The migration that swapped the original six competencies for the nine on
 * COS's review form, run against a live install's state.
 */
function runCompetencyReplacement(): void
{
    $migration = require database_path('migrations/2026_12_16_223151_replace_competencies_with_behavioral_set.php');
    $migration->up();
}

function openWithOldSet(): PerformanceEvaluation
{
    $employee = Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);

    return EvaluationOpener::open($employee, Carbon::parse('2026-07-01'));
}

beforeEach(function (): void {
    foreach (['Ownership', 'Candour', 'Craft'] as $name) {
        Competency::factory()->create(['name' => $name]);
    }
});

it('replaces the competency list with the nine on the form', function (): void {
    runCompetencyReplacement();

    expect(Competency::count())->toBe(9)
        ->and(Competency::first()->name)->toBe('Reliability First')
        ->and(Competency::first()->levels)->toHaveCount(5);
});

it('moves a draft nobody has touched onto the new nine', function (): void {
    $evaluation = openWithOldSet();

    runCompetencyReplacement();

    $rows = $evaluation->fresh()->evaluationCompetencies;

    expect($rows)->toHaveCount(9)
        ->and($rows->first()->competency_name)->toBe('Reliability First')
        ->and($rows->first()->levels[1])->toBe('Consistent')
        ->and($rows->first()->competency_id)->toBe(Competency::first()->id);
});

it('leaves alone anything already rated, self-assessed or released', function (string $state): void {
    $evaluation = openWithOldSet();

    match ($state) {
        'rated by HR' => $evaluation->evaluationCompetencies()->limit(1)->update(['rating' => 4]),
        'self-assessed' => $evaluation->markSelfAssessed(),
        'released' => $evaluation->update(['status' => EvaluationStatus::Released]),
    };

    runCompetencyReplacement();

    $rows = $evaluation->fresh()->evaluationCompetencies;

    // The snapshot stands on its own once its definition is gone.
    expect($rows)->toHaveCount(3)
        ->and($rows->pluck('competency_name')->all())->toBe(['Ownership', 'Candour', 'Craft'])
        ->and($rows->pluck('competency_id')->filter()->all())->toBe([]);
})->with(['rated by HR', 'self-assessed', 'released']);
