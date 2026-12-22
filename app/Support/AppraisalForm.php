<?php

namespace App\Support;

use App\Models\EvaluationCompetency;
use App\Models\PerformanceEvaluation;
use Carbon\CarbonImmutable;

/**
 * One appraisal laid out as COS's "Semiannual Performance Management" form,
 * for the PDF and Excel exports.
 *
 * Both exports read this and nothing else, the way the staff profile's screen
 * and PDF both read EmployeeProfile: a figure must not read one way in the
 * spreadsheet and another on paper.
 *
 * A released appraisal prints what it was stamped with. A draft prints what
 * release would stamp today -- the same live figures HR's scoring page shows
 * -- and says DRAFT, because it is HR's working copy.
 */
class AppraisalForm
{
    /**
     * @return array<string, mixed>
     */
    public static function for(PerformanceEvaluation $evaluation): array
    {
        $evaluation->loadMissing([
            'evaluationCompetencies',
            'evaluatedBy:id,name',
            'employee.user:id,name',
            'employee.position:id,title',
            'employee.pds:id,employee_id,surname,first_name,middle_name,name_extension',
        ]);

        $payload = EvaluationPayload::for($evaluation, true);
        $figures = $evaluation->isDraft() ? self::liveFigures($evaluation) : self::stampedFigures($payload);
        $band = EvaluationScoring::bandFor($figures['overall_percent']);
        $levels = EvaluationScoring::professionalLevels();

        return [
            'employee' => [
                'name' => $evaluation->employee->displayName(),
                'position' => $evaluation->employee->position?->title,
            ],
            'period_label' => $evaluation->periodLabel(),
            'half_label' => $evaluation->isSecondHalf() ? '2nd Semi-Annual' : '1st Semi-Annual',
            'is_draft' => $evaluation->isDraft(),
            'status_label' => $evaluation->status->label(),
            'released_at' => $payload['released_at'],
            'acknowledged_at' => $payload['acknowledged_at'],
            'self_assessed_at' => $payload['self_assessed_at'],
            'evaluated_by' => $payload['evaluated_by'],
            'groups' => self::groups($evaluation, $levels),
            'professional_levels' => array_values($levels),
            'kpi' => [
                'weight' => $figures['kpi_weight'],
                'percent' => $figures['kpi_percent'],
                'contribution' => EvaluationScoring::contribution($figures['kpi_percent'], $figures['kpi_weight']),
                'band' => EvaluationScoring::bandFor($figures['kpi_percent'])['label'] ?? null,
                'quarters' => self::quarters($evaluation, $figures['kpi_breakdown']),
            ],
            'competency' => [
                'weight' => $figures['competency_weight'],
                'percent' => $figures['competency_percent'],
                'self_percent' => $figures['self_competency_percent'],
                'contribution' => EvaluationScoring::contribution($figures['competency_percent'], $figures['competency_weight']),
            ],
            'overall' => [
                'percent' => $figures['overall_percent'],
                'band' => $band['label'] ?? null,
                'description' => $band['description'] ?? null,
            ],
            'development' => $payload['development'],
            'year' => self::year($evaluation, $figures['overall_percent']),
            'recommendation' => $payload['recommendation_label'],
            'overall_remarks' => $payload['overall_remarks'],
            'self_remarks' => $payload['self_remarks'],
            'development_notes' => $payload['development_notes'],
            'training_needs' => $payload['training_needs'],
        ];
    }

    /**
     * A file name such as "Appraisal-DELA-CRUZ-JUAN-2026-H1".
     */
    public static function fileName(PerformanceEvaluation $evaluation): string
    {
        return 'Appraisal-'.str($evaluation->employee->displayName())->slug()->upper()
            .'-'.$evaluation->period->year.'-H'.($evaluation->isSecondHalf() ? 2 : 1);
    }

    /**
     * What release would stamp, worked out now without saving it.
     *
     * @return array<string, mixed>
     */
    private static function liveFigures(PerformanceEvaluation $evaluation): array
    {
        $stamp = EvaluationScoring::stampFor($evaluation);

        return [
            ...$stamp,
            'kpi_breakdown' => EvaluationPayload::months($stamp['kpi_breakdown']),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private static function stampedFigures(array $payload): array
    {
        return [
            'kpi_breakdown' => $payload['kpi_breakdown'],
            'kpi_percent' => $payload['kpi_percent'],
            'kpi_weight' => $payload['kpi_weight'],
            'self_competency_percent' => $payload['self_competency_percent'],
            'competency_percent' => $payload['competency_percent'],
            'competency_weight' => $payload['competency_weight'],
            'overall_percent' => $payload['overall_percent'],
        ];
    }

    /**
     * The competencies under the form's three headings, each with both sides
     * of the form: the performance ratings (described by the professional
     * level's markers) and the development ratings (named by the
     * competency's own levels).
     *
     * @param  array<int, array{level: int, name: string, markers: list<string>}>  $levels
     * @return list<array{name: string, competencies: list<array<string, mixed>>}>
     */
    private static function groups(PerformanceEvaluation $evaluation, array $levels): array
    {
        $groups = [];

        foreach ($evaluation->evaluationCompetencies as $row) {
            $groups[CompetencyCatalog::groupFor($row->competency_name)][] = self::competency($row, $levels);
        }

        $order = [...array_keys(CompetencyCatalog::GROUPS), CompetencyCatalog::OTHER];

        return collect($order)
            ->filter(fn (string $name): bool => isset($groups[$name]))
            ->map(fn (string $name): array => ['name' => $name, 'competencies' => $groups[$name]])
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array{level: int, name: string, markers: list<string>}>  $levels
     * @return array<string, mixed>
     */
    private static function competency(EvaluationCompetency $row, array $levels): array
    {
        $levelName = fn (?int $rating): ?string => $rating === null ? null : ($row->levels[$rating - 1] ?? null);

        return [
            'name' => $row->competency_name,
            'indicators' => $row->indicators ?? [],
            'self_rating' => $row->self_rating,
            'self_markers' => $row->self_rating === null ? [] : ($levels[$row->self_rating]['markers'] ?? []),
            'self_remarks' => $row->self_remarks,
            'rating' => $row->rating,
            'markers' => $row->rating === null ? [] : ($levels[$row->rating]['markers'] ?? []),
            'remarks' => $row->remarks,
            // The form's per-competency column: the supervisor's rating as a
            // share of five, so 2 reads 0.4.
            'score' => $row->rating === null ? null : round($row->rating / 5, 2),
            'development_self_rating' => $row->development_self_rating,
            'development_self_level' => $levelName($row->development_self_rating),
            'development_rating' => $row->development_rating,
            'development_level' => $levelName($row->development_rating),
        ];
    }

    /**
     * The half's six months in its two quarters, a month with no released
     * review left blank rather than dropped, as on the form.
     *
     * @param  list<array{period: string, label: string, score: float, percent: float, band: string|null}>  $breakdown
     * @return list<array{label: string, months: list<array{month: string, percent: float|null, band: string|null}>}>
     */
    private static function quarters(PerformanceEvaluation $evaluation, array $breakdown): array
    {
        $byPeriod = collect($breakdown)->keyBy('period');
        $first = CarbonImmutable::parse($evaluation->period)->startOfMonth();
        $names = $evaluation->isSecondHalf()
            ? ['Third Quarter', 'Fourth Quarter']
            : ['First Quarter', 'Second Quarter'];

        $quarters = [];

        foreach ($names as $index => $name) {
            $months = [];

            for ($offset = 0; $offset < 3; $offset++) {
                $month = $first->addMonths($index * 3 + $offset);
                $recorded = $byPeriod->get($month->format('Y-m'));

                $months[] = [
                    'month' => $month->format('F'),
                    'percent' => $recorded['percent'] ?? null,
                    'band' => $recorded['band'] ?? null,
                ];
            }

            $quarters[] = ['label' => $name, 'months' => $months];
        }

        return $quarters;
    }

    /**
     * The year's two halves and its annual rating, with this appraisal's own
     * half shown as this appraisal reads -- a draft's live figure included --
     * so the front page never disagrees with the page it sits on.
     *
     * @return array<string, mixed>
     */
    private static function year(PerformanceEvaluation $evaluation, ?float $ownPercent): array
    {
        return EvaluationScoring::yearFor(
            $evaluation->employee,
            $evaluation->period->year,
            [$evaluation->periodKey() => $ownPercent],
        );
    }
}
