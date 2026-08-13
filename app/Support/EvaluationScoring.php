<?php

namespace App\Support;

use App\Enums\EvaluationRecommendation;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\KpiReview;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Turning six months of KPI results and a set of competency ratings into one
 * number for the half.
 *
 * The 1-5 scale, the bands and the tones are not restated here -- they are
 * KpiScoring's, and an appraisal that named its grades differently from the
 * monthly reviews feeding it would be indefensible. Only the blend is new.
 */
class EvaluationScoring
{
    /**
     * The weighted average of the competency ratings, or null while any is
     * unrated.
     *
     * Divided by the actual sum of the weights rather than by 100, for the
     * same reason as KpiScoring::weightedScore: the list is built one
     * competency at a time and is not forced to total 100, so a set allocated
     * to only 90 still has to average correctly rather than reading low.
     *
     * @param  Collection<int, EvaluationCompetency>  $rows
     */
    public static function competencyScore(Collection $rows): ?float
    {
        if ($rows->isEmpty()) {
            return null;
        }

        if ($rows->contains(fn (EvaluationCompetency $row): bool => $row->rating === null)) {
            return null;
        }

        $totalWeight = $rows->sum(fn (EvaluationCompetency $row): float => (float) $row->competency_weight);

        if ($totalWeight <= 0) {
            return null;
        }

        $weighted = $rows->sum(
            fn (EvaluationCompetency $row): float => $row->rating * (float) $row->competency_weight
        );

        return round($weighted / $totalWeight, 2);
    }

    /**
     * The month-by-month KPI results inside a half.
     *
     * Released reviews only. A draft is HR's working copy -- half-scored, not
     * yet shown to anybody -- and averaging one into an appraisal would put a
     * number in front of the employee that nobody had decided on.
     *
     * @return list<array{period: string, label: string, score: float}>
     */
    public static function kpiBreakdownFor(Employee $employee, CarbonInterface $period): array
    {
        [$start, $end] = self::halfBounds($period);

        return KpiReview::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', [KpiReviewStatus::Released, KpiReviewStatus::Acknowledged])
            ->whereNotNull('overall_score')
            ->whereBetween('period', [$start->toDateString(), $end->toDateString()])
            ->orderBy('period')
            ->get()
            ->map(fn (KpiReview $review): array => [
                'period' => $review->period->format('Y-m'),
                'label' => $review->period->format('M'),
                'score' => (float) $review->overall_score,
            ])
            ->values()
            ->all();
    }

    /**
     * The mean of those months, or null when the half holds none.
     *
     * A straight mean rather than a weighted one: every month counts the same,
     * and a half with four released months averages those four rather than
     * treating the missing two as zeros.
     *
     * @param  list<array{period: string, label: string, score: float}>  $breakdown
     */
    public static function kpiAverage(array $breakdown): ?float
    {
        if ($breakdown === []) {
            return null;
        }

        return round(collect($breakdown)->avg('score'), 2);
    }

    /**
     * The overall score, and the weights it was actually built from.
     *
     * When the half holds no released KPI months -- a new hire, or a cycle
     * nobody released -- the appraisal falls back to competencies at 100% and
     * says so in the weights it returns, rather than quietly averaging against
     * a zero the employee never earned.
     *
     * @return array{score: float|null, kpi_weight: float, competency_weight: float}
     */
    public static function blend(?float $kpiAverage, ?float $competencyScore): array
    {
        $kpiWeight = (float) config('performance.kpi_weight', 60);
        $competencyWeight = (float) config('performance.competency_weight', 40);

        if ($kpiAverage === null) {
            return [
                'score' => $competencyScore,
                'kpi_weight' => 0.0,
                'competency_weight' => 100.0,
            ];
        }

        if ($competencyScore === null) {
            return [
                'score' => null,
                'kpi_weight' => $kpiWeight,
                'competency_weight' => $competencyWeight,
            ];
        }

        $total = $kpiWeight + $competencyWeight;

        if ($total <= 0) {
            return ['score' => null, 'kpi_weight' => 0.0, 'competency_weight' => 0.0];
        }

        // Normalised against the configured total rather than assuming it is
        // 100, so a misconfigured 70/40 still produces a score on the 1-5
        // scale instead of one above it.
        $score = (($kpiAverage * $kpiWeight) + ($competencyScore * $competencyWeight)) / $total;

        return [
            'score' => round($score, 2),
            'kpi_weight' => $kpiWeight,
            'competency_weight' => $competencyWeight,
        ];
    }

    /**
     * The first and last day of the half a date falls in.
     *
     * Typed against CarbonInterface: the app runs on CarbonImmutable, so a
     * date read off a model is not Illuminate\Support\Carbon. The same thing
     * caught HrAnalytics::hiringByQuarter.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public static function halfBounds(CarbonInterface $period): array
    {
        $isSecond = $period->month >= 7;

        $start = $period->copy()->setMonth($isSecond ? 7 : 1)->startOfMonth();
        $end = $period->copy()->setMonth($isSecond ? 12 : 6)->endOfMonth();

        return [$start, $end];
    }

    /**
     * The half as it reads on screen, e.g. "January to June 2026".
     */
    public static function periodLabel(CarbonInterface $period): string
    {
        return $period->month >= 7
            ? 'July to December '.$period->year
            : 'January to June '.$period->year;
    }

    /**
     * The recommendation options, for the appraisal form.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function recommendationOptions(): array
    {
        return array_map(
            fn (EvaluationRecommendation $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            EvaluationRecommendation::cases(),
        );
    }
}
