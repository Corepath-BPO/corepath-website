<?php

namespace App\Support;

use App\Models\KpiScore;
use Illuminate\Support\Collection;

/**
 * Turning a set of 1-5 ratings into one number for the month.
 *
 * Kept in one place because three screens show the same figure -- HR's scoring
 * page computes it live, release stamps it, and both history lists read it
 * back -- and a total that differs between them is an argument nobody can
 * settle.
 */
class KpiScoring
{
    /**
     * The weighted average rating, or null when any KPI is still unrated.
     *
     * Divided by the actual sum of the weights rather than by 100. Weights are
     * deliberately not forced to total 100 -- see StoreKpiRequest, which
     * refuses to block a scorecard being built one KPI at a time -- so a
     * position allocated to only 90% still has to average correctly rather
     * than reading 10% low.
     *
     * @param  Collection<int, KpiScore>  $scores
     */
    public static function weightedScore(Collection $scores): ?float
    {
        if ($scores->isEmpty()) {
            return null;
        }

        // A partial average is a wrong number, not an incomplete one: leaving
        // a KPI out silently redistributes its weight across the others.
        if ($scores->contains(fn (KpiScore $score): bool => $score->rating === null)) {
            return null;
        }

        $totalWeight = $scores->sum(fn (KpiScore $score): float => (float) $score->kpi_weight);

        if ($totalWeight <= 0) {
            return null;
        }

        $weighted = $scores->sum(
            fn (KpiScore $score): float => $score->rating * (float) $score->kpi_weight
        );

        return round($weighted / $totalWeight, 2);
    }

    /**
     * What a score is called.
     *
     * The bands a Philippine performance appraisal is normally read in, so a
     * 4.10 reads as "Exceeds" rather than as a number needing a key.
     */
    public static function band(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 4.5 => 'Outstanding',
            $score >= 3.5 => 'Exceeds Expectations',
            $score >= 2.5 => 'Meets Expectations',
            $score >= 1.5 => 'Needs Improvement',
            default => 'Unsatisfactory',
        };
    }

    /**
     * How heavily to mark a score on screen.
     *
     * A semantic token, never a CSS class -- the colour is the Vue file's
     * decision.
     */
    public static function tone(?float $score): ?string
    {
        if ($score === null) {
            return null;
        }

        return match (true) {
            $score >= 3.5 => 'good',
            $score >= 2.5 => 'fair',
            default => 'poor',
        };
    }

    /**
     * The 1-5 scale, for the rating controls and their legends.
     *
     * @return list<array{value: int, label: string}>
     */
    public static function ratingOptions(): array
    {
        return [
            ['value' => 5, 'label' => '5 — Outstanding'],
            ['value' => 4, 'label' => '4 — Exceeds Expectations'],
            ['value' => 3, 'label' => '3 — Meets Expectations'],
            ['value' => 2, 'label' => '2 — Needs Improvement'],
            ['value' => 1, 'label' => '1 — Unsatisfactory'],
        ];
    }
}
