<?php

namespace App\Support;

use App\Enums\EmploymentStatus;
use App\Enums\KpiReviewStatus;
use App\Models\Employee;
use App\Models\Kpi;
use App\Models\KpiReview;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Opening a month's review, which is where the KPI set is frozen.
 *
 * Creating the review copies the position's KPIs onto it as they stand today.
 * Everything after that reads the copy, so retargeting or retiring a KPI
 * changes what future months are scored against and leaves finished months
 * exactly as they were read.
 */
class KpiReviewOpener
{
    /**
     * Open one employee's review for a month.
     *
     * Returns null when there is nothing to review: no position, a position
     * with no KPIs, or somebody who has left. Idempotent -- opening a month
     * twice returns the review already there rather than a second scorecard,
     * which is what makes the bulk action safe to press again.
     */
    public static function open(Employee $employee, Carbon $period): ?KpiReview
    {
        if ($employee->employment_status !== EmploymentStatus::Active) {
            return null;
        }

        $kpis = $employee->position?->kpis()->get();

        if ($kpis === null || $kpis->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($employee, $period, $kpis): KpiReview {
            $review = KpiReview::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'period' => $period->copy()->startOfMonth()->toDateString(),
                ],
                ['status' => KpiReviewStatus::Draft],
            );

            // Only on the first open. A review that already carries scores
            // must not have its snapshot refreshed underneath them.
            if ($review->wasRecentlyCreated) {
                $review->scores()->createMany(
                    $kpis->map(fn (Kpi $kpi): array => [
                        'kpi_id' => $kpi->id,
                        'kpi_name' => $kpi->name,
                        'kpi_target' => $kpi->target,
                        'kpi_weight' => $kpi->weight,
                    ])->all()
                );
            }

            return $review;
        });
    }

    /**
     * Open the month for everyone who has KPIs to be reviewed against.
     *
     * @return array{opened: int, skipped: int}
     */
    public static function openMonth(Carbon $period): array
    {
        $employees = Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->with('position.kpis')
            ->get();

        $opened = 0;

        foreach ($employees as $employee) {
            $review = self::open($employee, $period);

            // Counts first opens only. Pressing the button twice reports
            // nothing opened rather than claiming it did the work again.
            if ($review !== null && $review->wasRecentlyCreated) {
                $opened++;
            }
        }

        return [
            'opened' => $opened,
            'skipped' => $employees->count() - $opened,
        ];
    }

    /**
     * How many active employees have no KPIs to be reviewed against.
     *
     * Stated on the queue rather than left as a silent absence: a page that
     * simply omits people reads as though the month were complete.
     */
    public static function countWithoutKpis(): int
    {
        return Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->whereDoesntHave('position.kpis')
            ->count();
    }
}
