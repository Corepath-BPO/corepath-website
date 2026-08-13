<?php

namespace App\Support;

use App\Models\Employee;
use App\Models\EvaluationCompetency;
use App\Models\PerformanceEvaluation;

/**
 * A half-year appraisal shaped for the screens that show it.
 *
 * Four places render the same appraisal -- HR's scoring page, HR's staff
 * record, the employee's own list, and their 201 File -- and a figure that
 * reads differently in one of them is an argument nobody can settle.
 *
 * The rule this class exists to enforce, exactly as KpiReviewPayload does for
 * the monthly reviews: while an appraisal is a draft, HR's ratings, the scores
 * and the recommendation are left out of the employee's payload entirely. Not
 * hidden on screen -- absent. A draft has to be reachable by the employee,
 * because that is where they self-assess, so "not yet released" cannot be
 * implemented by keeping them off the page.
 */
class EvaluationPayload
{
    /**
     * @param  bool  $asHr  Whether the reader administers appraisals. False is
     *                      the employee's own view, which withholds a draft's scores.
     * @return array<string, mixed>
     */
    public static function for(PerformanceEvaluation $evaluation, bool $asHr): array
    {
        $evaluation->loadMissing(['evaluationCompetencies', 'evaluatedBy:id,name']);

        // HR always sees their own work. The employee sees it once released.
        $showsScores = $asHr || $evaluation->status->revealsScores();

        $overall = $evaluation->overall_score === null ? null : (float) $evaluation->overall_score;

        return [
            'id' => $evaluation->id,
            'period' => $evaluation->periodKey(),
            'period_label' => $evaluation->periodLabel(),
            'status' => $evaluation->status->value,
            'status_label' => $evaluation->status->label(),
            'tone' => $evaluation->status->tone(),
            'is_self_assessed' => $evaluation->isSelfAssessed(),
            'self_assessed_at' => $evaluation->self_assessed_at?->toFormattedDateString(),
            'self_remarks' => $evaluation->self_remarks,
            'is_acknowledged' => $evaluation->isAcknowledged(),
            'acknowledged_at' => $evaluation->acknowledged_at?->toFormattedDateString(),
            'released_at' => $evaluation->released_at?->toFormattedDateString(),
            'is_fully_rated' => $evaluation->isFullyRated(),
            'competencies' => $evaluation->evaluationCompetencies
                ->map(fn (EvaluationCompetency $row): array => self::competency($row, $showsScores))
                ->values()
                ->all(),
            ...$showsScores ? [
                // The months are HR's working material until release: they are
                // read off the employee's own KPI reviews, which they can see,
                // but the average feeding a score they have not been given yet
                // is not something to put in front of them.
                'kpi_breakdown' => $evaluation->kpi_breakdown ?? [],
                'kpi_average' => $evaluation->kpi_average === null ? null : (float) $evaluation->kpi_average,
                'kpi_weight' => (float) $evaluation->kpi_weight,
                'competency_score' => $evaluation->competency_score === null
                    ? null
                    : (float) $evaluation->competency_score,
                'competency_weight' => (float) $evaluation->competency_weight,
                'overall_score' => $overall,
                'overall_band' => KpiScoring::band($overall),
                'overall_tone' => KpiScoring::tone($overall),
                'overall_remarks' => $evaluation->overall_remarks,
                'development_notes' => $evaluation->development_notes,
                'training_needs' => $evaluation->training_needs,
                'recommendation' => $evaluation->recommendation?->value,
                'recommendation_label' => $evaluation->recommendation?->label(),
                'recommendation_short' => $evaluation->recommendation?->shortLabel(),
                'recommendation_tone' => $evaluation->recommendation?->tone(),
                'evaluated_by' => $evaluation->evaluatedBy?->name,
            ] : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function competency(EvaluationCompetency $row, bool $showsScores): array
    {
        return [
            'id' => $row->id,
            // The snapshot, not the live definition: this is what the employee
            // was appraised against that half, whatever the list says today.
            'competency_name' => $row->competency_name,
            'competency_weight' => (float) $row->competency_weight,
            'self_rating' => $row->self_rating,
            'self_remarks' => $row->self_remarks,
            ...$showsScores ? [
                'rating' => $row->rating,
                'remarks' => $row->remarks,
            ] : [],
        ];
    }

    /**
     * One employee's appraisal history.
     *
     * @return list<array<string, mixed>>
     */
    public static function forEmployee(Employee $employee, bool $asHr): array
    {
        return $employee->performanceEvaluations()
            ->with(['evaluationCompetencies', 'evaluatedBy:id,name'])
            ->get()
            ->map(fn (PerformanceEvaluation $evaluation): array => self::for($evaluation, $asHr))
            ->all();
    }
}
