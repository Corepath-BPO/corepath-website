<?php

use App\Enums\EmploymentStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\KpiReview;
use App\Models\PerformanceEvaluation;
use App\Support\EvaluationScoring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

/**
 * The arithmetic behind a half-year appraisal.
 *
 * The blend is the part nobody can check by eye once it is on a screen, so it
 * is pinned here against figures worked out by hand.
 */
function competencies(array $pairs): Collection
{
    return collect($pairs)->map(fn (array $pair): EvaluationCompetency => new EvaluationCompetency([
        'competency_name' => 'Competency',
        'competency_weight' => $pair[0],
        'rating' => $pair[1],
    ]));
}

it('averages the competency ratings by weight', function (): void {
    // 30x4 + 40x5 + 30x3 = 120 + 200 + 90 = 410, over 100 = 4.10
    expect(EvaluationScoring::competencyScore(competencies([[30, 4], [40, 5], [30, 3]])))
        ->toBe(4.1);
});

it('normalises competencies against the weights actually allocated', function (): void {
    // A set left at 90% must still average correctly rather than reading low.
    expect(EvaluationScoring::competencyScore(competencies([[40, 4], [50, 4]])))->toBe(4.0);
});

it('gives no competency score while any is unrated', function (): void {
    expect(EvaluationScoring::competencyScore(competencies([[50, 4], [50, null]])))->toBeNull()
        ->and(EvaluationScoring::competencyScore(collect()))->toBeNull()
        ->and(EvaluationScoring::competencyScore(competencies([[0, 4], [0, 5]])))->toBeNull();
});

it('blends the two halves against the configured split', function (): void {
    config(['performance.kpi_weight' => 60, 'performance.competency_weight' => 40]);

    // (4.15 x 0.60) + (4.10 x 0.40) = 2.49 + 1.64 = 4.13
    $result = EvaluationScoring::blend(4.15, 4.10);

    expect($result['score'])->toBe(4.13)
        ->and($result['kpi_weight'])->toBe(60.0)
        ->and($result['competency_weight'])->toBe(40.0);
});

it('falls back to competencies alone when the half holds no KPI months', function (): void {
    // A new hire, or a cycle nobody released. The row records what it did
    // rather than quietly averaging against a zero nobody earned.
    $result = EvaluationScoring::blend(null, 4.10);

    expect($result['score'])->toBe(4.1)
        ->and($result['kpi_weight'])->toBe(0.0)
        ->and($result['competency_weight'])->toBe(100.0);
});

it('gives no overall score while the competencies are unrated', function (): void {
    expect(EvaluationScoring::blend(4.15, null)['score'])->toBeNull();
});

it('keeps a misconfigured split on the 1-5 scale', function (): void {
    config(['performance.kpi_weight' => 70, 'performance.competency_weight' => 40]);

    // 110 total. Normalising against the real total rather than assuming 100
    // keeps this a rating rather than something above the scale.
    expect(EvaluationScoring::blend(4.0, 4.0)['score'])->toBe(4.0);
});

it('reads only released KPI months inside the half', function (): void {
    $employee = Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);

    $months = [
        ['2026-01-01', KpiReviewStatus::Released, 4.10],
        ['2026-02-01', KpiReviewStatus::Acknowledged, 4.30],
        // A draft is HR's working copy: averaging it would put a number in
        // front of the employee that nobody had decided on.
        ['2026-03-01', KpiReviewStatus::Draft, 1.00],
        // The next half over, which this appraisal has no business reading.
        ['2026-07-01', KpiReviewStatus::Released, 5.00],
    ];

    foreach ($months as [$period, $status, $score]) {
        KpiReview::factory()->create([
            'employee_id' => $employee->id,
            'period' => $period,
            'status' => $status,
            'overall_score' => $score,
        ]);
    }

    $breakdown = EvaluationScoring::kpiBreakdownFor($employee, Carbon::parse('2026-01-01'));

    expect($breakdown)->toHaveCount(2)
        ->and($breakdown[0]['period'])->toBe('2026-01')
        ->and($breakdown[0]['label'])->toBe('Jan')
        ->and(EvaluationScoring::kpiAverage($breakdown))->toBe(4.2);
});

it('averages the months present rather than treating the missing ones as zero', function (): void {
    $breakdown = [
        ['period' => '2026-01', 'label' => 'Jan', 'score' => 4.0],
        ['period' => '2026-02', 'label' => 'Feb', 'score' => 5.0],
    ];

    expect(EvaluationScoring::kpiAverage($breakdown))->toBe(4.5)
        ->and(EvaluationScoring::kpiAverage([]))->toBeNull();
});

it('bounds and labels each half', function (string $date, string $start, string $end, string $label): void {
    [$from, $to] = EvaluationScoring::halfBounds(Carbon::parse($date));

    expect($from->toDateString())->toBe($start)
        ->and($to->toDateString())->toBe($end)
        ->and(EvaluationScoring::periodLabel(Carbon::parse($date)))->toBe($label);
})->with([
    ['2026-01-01', '2026-01-01', '2026-06-30', 'January to June 2026'],
    ['2026-06-30', '2026-01-01', '2026-06-30', 'January to June 2026'],
    ['2026-07-01', '2026-07-01', '2026-12-31', 'July to December 2026'],
    ['2026-12-31', '2026-07-01', '2026-12-31', 'July to December 2026'],
]);

it('pins a period to the start of its half whatever date it is given', function (): void {
    $employee = Employee::factory()->create();

    $mid = PerformanceEvaluation::factory()->create([
        'employee_id' => $employee->id,
        'period' => '2026-09-17',
    ]);

    // Otherwise the unique index on (employee_id, period) would let one half
    // be opened a hundred and eighty times.
    expect($mid->fresh()->getRawOriginal('period'))->toBe('2026-07-01')
        ->and($mid->fresh()->periodLabel())->toBe('July to December 2026')
        ->and($mid->fresh()->periodKey())->toBe('2026-2');
});
