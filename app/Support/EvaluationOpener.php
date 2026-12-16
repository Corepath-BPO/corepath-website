<?php

namespace App\Support;

use App\Enums\EmploymentStatus;
use App\Enums\EvaluationStatus;
use App\Models\Competency;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Opening a half's appraisals, which is where the competency list is frozen.
 *
 * Creating the appraisal copies the company-wide competencies onto it as they
 * stand today. Everything after that reads the copy, so reweighting or
 * retiring a competency changes what future halves are appraised against and
 * leaves finished ones exactly as they were read.
 */
class EvaluationOpener
{
    /**
     * Open one employee's appraisal for a half.
     *
     * Returns null when there is nothing to appraise: nobody has defined any
     * competencies yet, or the employee has left. Idempotent -- opening a half
     * twice returns the appraisal already there rather than a second one,
     * which is what makes the bulk action safe to press again.
     */
    public static function open(Employee $employee, Carbon $period): ?PerformanceEvaluation
    {
        if ($employee->employment_status !== EmploymentStatus::Active) {
            return null;
        }

        $competencies = Competency::query()->orderBy('id')->get();

        if ($competencies->isEmpty()) {
            return null;
        }

        // Pinned here rather than left to the model's mutator: firstOrCreate
        // matches on the raw values it is handed, so an unnormalised date
        // would look for "17 September", find nothing, and try to insert a
        // second appraisal for a half that already has one.
        [$start] = EvaluationScoring::halfBounds($period);

        return DB::transaction(function () use ($employee, $start, $competencies): PerformanceEvaluation {
            $evaluation = PerformanceEvaluation::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period' => $start->toDateString(),
                ],
                ['status' => EvaluationStatus::Draft],
            );

            // Only on the first open. An appraisal that already carries
            // ratings must not have its snapshot refreshed underneath them.
            if ($evaluation->wasRecentlyCreated) {
                $evaluation->evaluationCompetencies()->createMany(
                    $competencies->map(fn (Competency $competency): array => [
                        'competency_id' => $competency->id,
                        'competency_name' => $competency->name,
                        'competency_weight' => $competency->weight,
                        'indicators' => $competency->indicators,
                        'levels' => $competency->levels,
                    ])->all()
                );
            }

            return $evaluation;
        });
    }

    /**
     * Open the half for everyone still employed.
     *
     * @return array{opened: int, skipped: int}
     */
    public static function openHalf(Carbon $period): array
    {
        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->get();

        $opened = 0;

        foreach ($employees as $employee) {
            $evaluation = self::open($employee, $period);

            // Counts first opens only. Pressing the button twice reports
            // nothing opened rather than claiming it did the work again.
            if ($evaluation !== null && $evaluation->wasRecentlyCreated) {
                $opened++;
            }
        }

        return [
            'opened' => $opened,
            'skipped' => $employees->count() - $opened,
        ];
    }
}
