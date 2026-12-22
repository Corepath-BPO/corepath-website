<?php

namespace App\Support;

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\KpiReview;
use App\Models\PerformanceEvaluation;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Turning six months of KPI results and two sets of competency ratings into
 * one percentage for the half, as COS's semi-annual review form does.
 *
 * Ratings are still entered on KpiScoring's 1-5 scale -- the monthly reviews
 * feeding this are scored on it -- and read here as a share of the five they
 * could have been. The bands are the form's, in config/performance.php.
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
     * @return list<array{period: string, label: string, score: float, percent: float}>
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
                'percent' => self::toPercent((float) $review->overall_score),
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
     * A set of 1-5 ratings as a percentage of the most they could score.
     *
     * The form's arithmetic: the nine ratings out of a possible 45, so 29
     * reads 64.44%. Weighted, so a list HR later reweights still averages
     * correctly; with the equal weights the form uses it is the same figure.
     * Worked from the unrounded average -- going through competencyScore's two
     * decimals would turn 3.2222 into 3.22 and 64.44% into 64.40%.
     *
     * Null while any row is unrated in that column: a partial average is a
     * wrong number, not an incomplete one.
     *
     * @param  Collection<int, EvaluationCompetency>  $rows
     * @param  'rating'|'self_rating'  $column
     */
    public static function competencyPercent(Collection $rows, string $column = 'rating'): ?float
    {
        if ($rows->isEmpty()) {
            return null;
        }

        if ($rows->contains(fn (EvaluationCompetency $row): bool => $row->{$column} === null)) {
            return null;
        }

        $totalWeight = $rows->sum(fn (EvaluationCompetency $row): float => (float) $row->competency_weight);

        if ($totalWeight <= 0) {
            return null;
        }

        $weighted = $rows->sum(
            fn (EvaluationCompetency $row): float => $row->{$column} * (float) $row->competency_weight
        );

        return round($weighted / $totalWeight / 5 * 100, 2);
    }

    /**
     * The half's KPI average as a percentage, or null when it holds none.
     *
     * A monthly review is a 1-5 weighted average, so 4.25 is 85%. Taken from
     * the unrounded mean of the months for the same reason as above.
     *
     * @param  list<array{period: string, label: string, score: float}>  $breakdown
     */
    public static function kpiPercent(array $breakdown): ?float
    {
        if ($breakdown === []) {
            return null;
        }

        return round(collect($breakdown)->avg('score') / 5 * 100, 2);
    }

    /**
     * One 1-5 score as a percentage.
     */
    public static function toPercent(float $score): float
    {
        return round($score / 5 * 100, 2);
    }

    /**
     * The overall result, and the weights it was actually built from.
     *
     *   overall = KPI% x 75% + supervisor% x 25%
     *
     * The supervisor's competency ratings alone, as on the form's 22 Dec 2026
     * revision: its competency column is each supervisor rating out of five
     * (2 reads 0.4), and its 19% Total Competency Score is the supervisor's
     * 35 of 45 at 25%. The employee's self-assessment is still taken and
     * shown beside it, but no longer moves the result. Appraisals released
     * before the revision keep the average they were stamped with.
     *
     * When the half holds no released KPI months -- a new hire, or a cycle
     * nobody released -- the competency score is the result at 100%, and the
     * weights returned say so.
     *
     * @return array{competency_percent: float|null, overall_percent: float|null, kpi_weight: float, competency_weight: float}
     */
    public static function result(?float $kpiPercent, ?float $supervisorPercent): array
    {
        $kpiWeight = (float) config('performance.kpi_weight', 75);
        $competencyWeight = (float) config('performance.competency_weight', 25);

        if ($supervisorPercent === null) {
            return [
                'competency_percent' => null,
                'overall_percent' => null,
                'kpi_weight' => $kpiPercent === null ? 0.0 : $kpiWeight,
                'competency_weight' => $kpiPercent === null ? 100.0 : $competencyWeight,
            ];
        }

        $competencyPercent = round($supervisorPercent, 2);

        if ($kpiPercent === null) {
            return [
                'competency_percent' => $competencyPercent,
                'overall_percent' => $competencyPercent,
                'kpi_weight' => 0.0,
                'competency_weight' => 100.0,
            ];
        }

        $total = $kpiWeight + $competencyWeight;

        if ($total <= 0) {
            return [
                'competency_percent' => $competencyPercent,
                'overall_percent' => null,
                'kpi_weight' => 0.0,
                'competency_weight' => 0.0,
            ];
        }

        // Normalised against the configured total rather than assuming it is
        // 100, so a misconfigured 80/40 still lands on the 0-100 scale.
        $overall = (($kpiPercent * $kpiWeight) + ($supervisorPercent * $competencyWeight)) / $total;

        return [
            'competency_percent' => $competencyPercent,
            'overall_percent' => round($overall, 2),
            'kpi_weight' => $kpiWeight,
            'competency_weight' => $competencyWeight,
        ];
    }

    /**
     * What one part contributes to the overall, in points of a hundred: the
     * form's "Total Performance Score" (KPI% x 75%) and "Total Competency
     * Score" (competency% x 25%). Null when the part is.
     */
    public static function contribution(?float $percent, float $weight): ?float
    {
        return $percent === null ? null : round($percent * $weight / 100, 2);
    }

    /**
     * The straight mean of one column of Development Assessment ratings, or
     * null while any is unrated. Unweighted: the form divides by nine.
     *
     * @param  Collection<int, EvaluationCompetency>  $rows
     * @param  'development_rating'|'development_self_rating'  $column
     */
    public static function developmentAverage(Collection $rows, string $column): ?float
    {
        if ($rows->isEmpty() || $rows->contains(fn (EvaluationCompetency $row): bool => $row->{$column} === null)) {
            return null;
        }

        return round($rows->avg(fn (EvaluationCompetency $row): int => (int) $row->{$column}), 2);
    }

    /**
     * The professional levels, 1 first, as config/performance.php defines them.
     * An unnamed level reads "Level 2".
     *
     * @return array<int, array{level: int, name: string, markers: list<string>}>
     */
    public static function professionalLevels(): array
    {
        $levels = [];

        foreach (config('performance.professional_levels', []) as $level => $definition) {
            $levels[(int) $level] = [
                'level' => (int) $level,
                'name' => (string) ($definition['name'] ?? null ?: 'Level '.$level),
                'markers' => array_values($definition['markers'] ?? []),
            ];
        }

        ksort($levels);

        return $levels;
    }

    /**
     * The level an average names: 3.89 rounds to 4, Subject Matter Expert.
     *
     * @return array{level: int, name: string, markers: list<string>}|null
     */
    public static function professionalLevelFor(?float $average): ?array
    {
        if ($average === null) {
            return null;
        }

        $level = max(1, min(5, (int) round($average)));

        return self::professionalLevels()[$level] ?? null;
    }

    /**
     * The year an appraisal belongs to, as the form's front page shows it:
     * each half's overall result and the annual rating.
     *
     * Released halves only, by the same rule as the KPI months -- a draft is
     * HR's working copy. The annual rating is the mean of the halves that
     * have one; a year with only its first half released is that half alone,
     * and says so through "complete".
     *
     * $override puts in a half's figure as the caller has it -- an export of
     * a draft shows its own half's live figure, keyed "2026-1".
     *
     * @param  array<string, float|null>  $override
     * @return array{year: int, halves: list<array{key: string, label: string, overall_percent: float|null, band: string|null}>, annual_percent: float|null, annual_band: string|null, annual_description: string|null, complete: bool}
     */
    public static function yearFor(Employee $employee, int $year, array $override = []): array
    {
        $released = PerformanceEvaluation::query()
            ->where('employee_id', $employee->id)
            ->whereYear('period', $year)
            ->whereIn('status', [EvaluationStatus::Released, EvaluationStatus::Acknowledged])
            ->get()
            ->keyBy(fn (PerformanceEvaluation $evaluation): int => $evaluation->isSecondHalf() ? 2 : 1);

        $halves = [];

        foreach ([1 => '1st Semi-Annual', 2 => '2nd Semi-Annual'] as $half => $label) {
            $key = $year.'-'.$half;
            $percent = array_key_exists($key, $override)
                ? $override[$key]
                : $released->get($half)?->overallPercent();

            $halves[] = [
                'key' => $key,
                'label' => $label,
                'overall_percent' => $percent,
                'band' => self::bandFor($percent)['label'] ?? null,
            ];
        }

        $scored = array_filter(array_column($halves, 'overall_percent'), fn (?float $percent): bool => $percent !== null);
        $annual = $scored === [] ? null : round(array_sum($scored) / count($scored), 2);
        $band = self::bandFor($annual);

        return [
            'year' => $year,
            'halves' => $halves,
            'annual_percent' => $annual,
            'annual_band' => $band['label'] ?? null,
            'annual_description' => $band['description'] ?? null,
            'complete' => count($scored) === 2,
        ];
    }

    /**
     * Every figure an appraisal is released with, ready to stamp onto it.
     *
     * The 1-5 kpi_average and competency_score are kept alongside the
     * percentages: they are what HR's ratings actually were, and what the
     * monthly reviews were scored on. overall_score is not written -- the
     * result is a percentage now, and a second figure for the same thing on
     * the same row is one that will eventually be read by mistake.
     *
     * @return array<string, mixed>
     */
    public static function stampFor(PerformanceEvaluation $evaluation): array
    {
        $evaluation->loadMissing(['employee', 'evaluationCompetencies']);

        $rows = $evaluation->evaluationCompetencies;
        $breakdown = self::kpiBreakdownFor($evaluation->employee, $evaluation->period);
        $kpiPercent = self::kpiPercent($breakdown);
        $selfPercent = self::competencyPercent($rows, 'self_rating');
        $supervisorPercent = self::competencyPercent($rows, 'rating');
        $result = self::result($kpiPercent, $supervisorPercent);

        return [
            'kpi_breakdown' => $breakdown,
            'kpi_average' => self::kpiAverage($breakdown),
            'kpi_percent' => $kpiPercent,
            'kpi_weight' => $result['kpi_weight'],
            'competency_score' => self::competencyScore($rows),
            'self_competency_percent' => $selfPercent,
            'supervisor_competency_percent' => $supervisorPercent,
            'competency_percent' => $result['competency_percent'],
            'competency_weight' => $result['competency_weight'],
            'overall_percent' => $result['overall_percent'],
        ];
    }

    /**
     * The rating bands, best first, as config/performance.php defines them.
     *
     * @return list<array{min: float, label: string, tone: string, description: string}>
     */
    public static function bands(): array
    {
        return array_values(array_map(
            fn (array $band): array => [
                'min' => (float) $band['min'],
                'label' => (string) $band['label'],
                'tone' => (string) $band['tone'],
                'description' => (string) $band['description'],
            ],
            config('performance.bands', []),
        ));
    }

    /**
     * The band a percentage falls in, or null for no score.
     *
     * Judged on the whole percent the form prints: 90.4 reads 90, Satisfactory.
     *
     * @return array{min: float, label: string, tone: string, description: string}|null
     */
    public static function bandFor(?float $percent): ?array
    {
        if ($percent === null) {
            return null;
        }

        $whole = round($percent);

        foreach (self::bands() as $band) {
            if ($whole >= $band['min']) {
                return $band;
            }
        }

        return null;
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
