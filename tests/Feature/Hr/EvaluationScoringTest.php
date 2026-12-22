<?php

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\KpiReview;
use App\Models\PerformanceEvaluation;
use App\Support\CompetencyCatalog;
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

it('reproduces the revised COS review form', function (): void {
    // The 22 Dec 2026 sample, in the catalog's order (Reliability, Ownership,
    // Communication, Client-Orientation, Problem-Solving, Continuous
    // Improvement, Collaboration, Adaptability, Leadership). Supervisor 35 of
    // 45; months 83, 86, 89, 84, 89 and 83 percent.
    $self = [1, 2, 5, 5, 5, 5, 5, 5, 4];
    $supervisor = [2, 4, 5, 5, 3, 3, 4, 5, 4];

    $rows = collect(CompetencyCatalog::behavioral())->map(fn (array $competency, int $index): EvaluationCompetency => new EvaluationCompetency([
        'competency_name' => $competency['name'],
        'competency_weight' => $competency['weight'],
        'self_rating' => $self[$index],
        'rating' => $supervisor[$index],
    ]));

    $months = collect([4.15, 4.30, 4.45, 4.20, 4.45, 4.15])
        ->map(fn (float $score, int $index): array => ['period' => "2026-0{$index}", 'label' => 'M', 'score' => $score])
        ->all();

    $supervisorPercent = EvaluationScoring::competencyPercent($rows);
    $kpiPercent = EvaluationScoring::kpiPercent($months);
    $result = EvaluationScoring::result($kpiPercent, $supervisorPercent);

    // The form's per-competency column is the supervisor's rating out of five
    // (2 reads 0.4), and its 19% Total Competency Score is 77.78 x 25%. Its
    // 86% half rating, "86-90% Satisfactory", is the 85.67% KPI average.
    expect($supervisorPercent)->toBe(77.78)
        ->and(EvaluationScoring::contribution($supervisorPercent, 25))->toBe(19.45)
        ->and($kpiPercent)->toBe(85.67)
        ->and(EvaluationScoring::bandFor($kpiPercent)['label'])->toBe('Satisfactory')
        ->and($result['competency_percent'])->toBe(77.78)
        // 85.67 x 0.75 + 77.78 x 0.25 = 64.25 + 19.45
        ->and($result['overall_percent'])->toBe(83.7)
        ->and($result['kpi_weight'])->toBe(75.0)
        ->and($result['competency_weight'])->toBe(25.0);
});

it('names the professional level from the development averages, as on the form', function (): void {
    $selfRatings = [5, 4, 3, 4, 4, 4, 3, 4, 4];
    $supervisorRatings = [5, 3, 3, 3, 3, 4, 4, 2, 2];

    $rows = collect($selfRatings)->map(fn (int $rating, int $index): EvaluationCompetency => new EvaluationCompetency([
        'development_self_rating' => $rating,
        'development_rating' => $supervisorRatings[$index],
    ]));

    $self = EvaluationScoring::developmentAverage($rows, 'development_self_rating');
    $supervisor = EvaluationScoring::developmentAverage($rows, 'development_rating');

    expect($self)->toBe(3.89)
        ->and(EvaluationScoring::professionalLevelFor($self)['name'])->toBe('Subject Matter Expert')
        ->and($supervisor)->toBe(3.22)
        ->and(EvaluationScoring::professionalLevelFor($supervisor)['name'])->toBe('Advanced')
        // Unnamed on the form, so it reads by number until HR names it.
        ->and(EvaluationScoring::professionalLevelFor(1.2)['name'])->toBe('Level 1')
        ->and(EvaluationScoring::professionalLevelFor(null))->toBeNull();

    $rows->first()->development_rating = null;

    expect(EvaluationScoring::developmentAverage($rows, 'development_rating'))->toBeNull();
});

it('names each band on the whole percent the form prints', function (float $percent, string $label): void {
    expect(EvaluationScoring::bandFor($percent)['label'])->toBe($label);
})->with([
    [95.5, 'Outstanding'],
    [95.49, 'Very Satisfactory'],
    [91.0, 'Very Satisfactory'],
    [90.5, 'Very Satisfactory'],
    [90.49, 'Satisfactory'],
    [86.0, 'Satisfactory'],
    [85.5, 'Satisfactory'],
    [85.49, 'Requires Improvement'],
    [76.0, 'Requires Improvement'],
    [75.49, 'Unsatisfactory'],
    [0.0, 'Unsatisfactory'],
]);

it('counts only the supervisor, whether or not the employee self-assessed', function (): void {
    // 80 x 0.75 + 70 x 0.25 = 60 + 17.5
    $result = EvaluationScoring::result(80.0, 70.0);

    expect($result['competency_percent'])->toBe(70.0)
        ->and($result['overall_percent'])->toBe(77.5);
});

it('falls back to the competency score alone when the half holds no KPI months', function (): void {
    // A new hire, or a cycle nobody released. The row records what it did
    // rather than quietly averaging against a zero nobody earned.
    $result = EvaluationScoring::result(null, 80.0);

    expect($result['overall_percent'])->toBe(80.0)
        ->and($result['kpi_weight'])->toBe(0.0)
        ->and($result['competency_weight'])->toBe(100.0);
});

it('gives no overall result while the supervisor has not rated every competency', function (): void {
    $rows = competencies([[50, 4], [50, null]]);

    expect(EvaluationScoring::competencyPercent($rows))->toBeNull()
        ->and(EvaluationScoring::result(80.0, null)['overall_percent'])->toBeNull();
});

it('rates the year as the mean of its released halves', function (): void {
    $employee = Employee::factory()->create();

    PerformanceEvaluation::factory()->create([
        'employee_id' => $employee->id,
        'period' => '2026-01-01',
        'status' => EvaluationStatus::Released,
        'overall_percent' => 86.0,
    ]);

    // A draft is HR's working copy and does not count toward the year.
    $draft = PerformanceEvaluation::factory()->create([
        'employee_id' => $employee->id,
        'period' => '2026-07-01',
        'status' => EvaluationStatus::Draft,
        'overall_percent' => 50.0,
    ]);

    $half = EvaluationScoring::yearFor($employee, 2026);

    expect($half['annual_percent'])->toBe(86.0)
        ->and($half['complete'])->toBeFalse()
        ->and($half['halves'][1]['overall_percent'])->toBeNull();

    $draft->update(['status' => EvaluationStatus::Released, 'overall_percent' => 91.0]);

    $full = EvaluationScoring::yearFor($employee, 2026);

    // (86 + 91) / 2
    expect($full['annual_percent'])->toBe(88.5)
        ->and($full['annual_band'])->toBe('Satisfactory')
        ->and($full['complete'])->toBeTrue();
});

it('keeps a misconfigured split on the percentage scale', function (): void {
    config(['performance.kpi_weight' => 80, 'performance.competency_weight' => 40]);

    // 120 total. Normalising against the real total rather than assuming 100
    // keeps the result a percentage rather than something above 100.
    expect(EvaluationScoring::result(90.0, 90.0)['overall_percent'])->toBe(90.0);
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
