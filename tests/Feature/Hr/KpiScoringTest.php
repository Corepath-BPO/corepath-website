<?php

use App\Models\KpiScore;
use App\Support\KpiScoring;
use Illuminate\Support\Collection;

/**
 * The arithmetic behind a month's result, tested on its own.
 *
 * No database: these are pure calculations, and the thing worth locking in is
 * that a weighting nobody can reproduce by hand never ships.
 */
function scores(array $pairs): Collection
{
    return collect($pairs)->map(fn (array $pair): KpiScore => new KpiScore([
        'kpi_name' => 'KPI',
        'kpi_weight' => $pair[0],
        'rating' => $pair[1],
    ]));
}

it('averages the ratings by weight', function (): void {
    // 40x4 + 35x5 + 25x3 = 160 + 175 + 75 = 410, over 100 = 4.10
    $result = KpiScoring::weightedScore(scores([[40, 4], [35, 5], [25, 3]]));

    expect($result)->toBe(4.1)
        ->and(KpiScoring::band($result))->toBe('Exceeds Expectations');
});

it('normalises against the weights actually allocated, not against 100', function (): void {
    // A scorecard left at 90% must still average correctly. Dividing by 100
    // would read 3.60 here -- a full grade low, purely because HR had not
    // finished allocating.
    $result = KpiScoring::weightedScore(scores([[40, 4], [50, 4]]));

    expect($result)->toBe(4.0);
});

it('gives no result while any KPI is unrated', function (): void {
    // A partial average silently redistributes the missing KPI's weight
    // across the rest, which is a wrong number rather than an incomplete one.
    expect(KpiScoring::weightedScore(scores([[50, 4], [50, null]])))->toBeNull()
        ->and(KpiScoring::weightedScore(collect()))->toBeNull();
});

it('gives no result when the weights come to nothing', function (): void {
    expect(KpiScoring::weightedScore(scores([[0, 5], [0, 3]])))->toBeNull();
});

it('names each band at its boundary', function (float $score, string $band): void {
    expect(KpiScoring::band($score))->toBe($band);
})->with([
    [5.0, 'Outstanding'],
    [4.5, 'Outstanding'],
    [4.49, 'Exceeds Expectations'],
    [3.5, 'Exceeds Expectations'],
    [3.49, 'Meets Expectations'],
    [2.5, 'Meets Expectations'],
    [2.49, 'Needs Improvement'],
    [1.5, 'Needs Improvement'],
    [1.49, 'Unsatisfactory'],
    [1.0, 'Unsatisfactory'],
]);

it('has no band or tone without a score', function (): void {
    expect(KpiScoring::band(null))->toBeNull()
        ->and(KpiScoring::tone(null))->toBeNull();
});

it('tones a score for the screen', function (): void {
    expect(KpiScoring::tone(4.1))->toBe('good')
        ->and(KpiScoring::tone(3.0))->toBe('fair')
        ->and(KpiScoring::tone(2.0))->toBe('poor');
});

it('offers the full 1-5 scale, best first', function (): void {
    $options = KpiScoring::ratingOptions();

    expect($options)->toHaveCount(5)
        ->and($options[0]['value'])->toBe(5)
        ->and($options[4]['value'])->toBe(1);
});
