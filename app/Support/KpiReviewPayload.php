<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\KpiReview;
use App\Models\KpiScore;

/**
 * A month's review shaped for the screens that show it.
 *
 * Four places render the same review -- HR's scoring page, HR's staff record,
 * the employee's own list, and their 201 File -- and a figure that reads
 * differently in one of them is an argument nobody can settle.
 *
 * The rule this class exists to enforce: while a review is a draft, HR's
 * ratings and the overall result are left out of the employee's payload
 * entirely. Not hidden on screen -- absent. A draft has to be reachable by the
 * employee, because that is where they self-assess, so "not yet released"
 * cannot be implemented by keeping them off the page.
 */
class KpiReviewPayload
{
    /**
     * @param  bool  $asHr  Whether the reader administers reviews. False is the
     *                      employee's own view, which withholds a draft's scores.
     * @return array<string, mixed>
     */
    public static function for(KpiReview $review, bool $asHr): array
    {
        $review->loadMissing(['scores', 'scoredBy:id,name']);

        // HR always sees their own work. The employee sees it once released.
        $showsScores = $asHr || $review->status->revealsScores();

        return [
            'id' => $review->id,
            'period' => $review->period->format('Y-m'),
            'period_label' => $review->periodLabel(),
            'status' => $review->status->value,
            'status_label' => $review->status->label(),
            'tone' => $review->status->tone(),
            'is_self_assessed' => $review->isSelfAssessed(),
            'self_assessed_at' => $review->self_assessed_at?->toFormattedDateString(),
            'self_remarks' => $review->self_remarks,
            // The employee's own entry, so never withheld from them.
            'external_score' => $review->external_score === null ? null : (float) $review->external_score,
            'external_report_name' => $review->external_report_name,
            'external_report_url' => $review->hasExternalReport()
                ? route('kpi-reviews.report', $review)
                : null,
            'is_acknowledged' => $review->isAcknowledged(),
            'acknowledged_at' => $review->acknowledged_at?->toFormattedDateString(),
            'released_at' => $review->released_at?->toFormattedDateString(),
            'is_fully_scored' => $review->isFullyScored(),
            'scores' => $review->scores
                ->map(fn (KpiScore $score): array => self::score($score, $showsScores))
                ->values()
                ->all(),
            ...$showsScores ? [
                'overall_score' => $review->overall_score === null
                    ? null
                    : (float) $review->overall_score,
                'overall_band' => KpiScoring::band(
                    $review->overall_score === null ? null : (float) $review->overall_score
                ),
                'overall_tone' => KpiScoring::tone(
                    $review->overall_score === null ? null : (float) $review->overall_score
                ),
                'overall_remarks' => $review->overall_remarks,
                'scored_by' => $review->scoredBy?->name,
            ] : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function score(KpiScore $score, bool $showsScores): array
    {
        return [
            'id' => $score->id,
            // The snapshot, not the live definition: this is what the employee
            // was measured against that month, whatever the KPI says today.
            'kpi_name' => $score->kpi_name,
            'kpi_target' => $score->kpi_target,
            'kpi_weight' => (float) $score->kpi_weight,
            'self_rating' => $score->self_rating,
            'self_remarks' => $score->self_remarks,
            // The employee's own entry, so never withheld from them.
            'external_score' => $score->external_score === null ? null : (float) $score->external_score,
            'external_report_name' => $score->external_report_name,
            'external_report_url' => $score->hasExternalReport()
                ? route('kpi-reviews.external-report', [$score->kpi_review_id, $score->id])
                : null,
            ...$showsScores ? [
                'rating' => $score->rating,
                'remarks' => $score->remarks,
            ] : [],
        ];
    }

    /**
     * One employee's review history.
     *
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(Employee $employee, bool $asHr): array
    {
        return $employee->kpiReviews()
            ->with(['scores', 'scoredBy:id,name'])
            ->get()
            ->map(fn (KpiReview $review): array => self::for($review, $asHr))
            ->all();
    }
}
