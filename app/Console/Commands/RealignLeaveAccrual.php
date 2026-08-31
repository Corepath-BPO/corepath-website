<?php

namespace App\Console\Commands;

use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Support\LeaveAccrual;
use App\Support\LeaveLedger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Move existing accrual figures onto the current schedule.
 *
 * Staff carrying a year-to-date figure from an older schedule -- 6.70 from the
 * one-decimal column, or 6.67 from the prorated one -- would otherwise get one
 * more uneven month before the new schedule takes hold, because the next
 * accrual grants the gap between where they are and where they should be.
 * Realigning now makes that next grant a clean 0.83.
 *
 * Run once after the schedule changes. Safe to run again: once a figure
 * matches its target there is nothing to do, so a second run reports zero.
 */
#[Signature('leave:realign-accrual {--dry-run : Report what would change without writing anything}')]
#[Description('Realign year-to-date leave accrual to the current monthly schedule.')]
class RealignLeaveAccrual extends Command
{
    /**
     * The widest gap a rounding artefact can open.
     *
     * A one-decimal target sits at most half of one tenth from the real figure
     * (0.05), and the flat schedule sits at most another 0.04 below the
     * prorated one it replaced -- so 0.09 covers both, and covers them
     * together for anyone who missed the first realignment.
     *
     * Anything past this is not rounding: it is somebody who has genuinely not
     * accrued yet this year, and the smallest real month is 0.83, nowhere near
     * the tolerance. Granting them the difference here would hand out months of
     * accrual under the label "rounding correction" and then hand it out again
     * when leave:accrue-credits next runs.
     */
    private const ROUNDING_TOLERANCE = 0.09;

    public function handle(): int
    {
        // Measured against the last month that ended, which is what the clock
        // is meant to be carrying -- not the month in progress.
        $period = LeaveAccrual::currentPeriod();
        $target = LeaveAccrual::targetForMonth($period->month);
        $dryRun = (bool) $this->option('dry-run');

        $rows = [];
        $net = 0.0;

        Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            // Anyone still on a previous year's clock is left alone: their next
            // accrual resets the figure to zero and regrants it correctly, so
            // there is nothing here to repair.
            ->where('leave_accrual_year', $period->year)
            ->with('user:id,name')
            ->chunkById(200, function ($employees) use ($target, $dryRun, &$rows, &$net): void {
                foreach ($employees as $employee) {
                    $delta = round($target - (float) $employee->leave_accrued_ytd, 2);

                    // Only rounding crumbs. Anyone further behind than that is
                    // owed real accrual, which is leave:accrue-credits' job to
                    // grant and to label correctly.
                    if ($delta === 0.0 || abs($delta) > self::ROUNDING_TOLERANCE) {
                        continue;
                    }

                    $rows[] = [
                        $employee->user?->name ?? "Employee #{$employee->id}",
                        number_format((float) $employee->leave_accrued_ytd, 2),
                        number_format($target, 2),
                        sprintf('%+.2f', $delta),
                    ];
                    $net += $delta;

                    if ($dryRun) {
                        continue;
                    }

                    $employee->forceFill(['leave_accrued_ytd' => $target])->save();

                    // The balance moves with the figure and the movement is
                    // logged, so the ledger still reconciles afterwards rather
                    // than quietly disagreeing with the accrual total by the
                    // rounding crumb.
                    LeaveLedger::post(
                        $employee,
                        LeaveCreditType::Correction,
                        $delta,
                        note: __('Rounding correction: accrual moved to the current monthly schedule'),
                    );
                }
            });

        if ($rows === []) {
            $this->info("Nothing to realign — no active staff member is carrying a rounding artefact against {$target} days year-to-date.");
            $this->comment('Anyone genuinely behind on accrual is left to leave:accrue-credits.');

            return self::SUCCESS;
        }

        $this->table(['Staff', 'Accrued', 'Should be', 'Change'], $rows);

        $this->info(sprintf(
            '%s %d staff member(s), %+.2f days net.',
            $dryRun ? 'Would realign' : 'Realigned',
            count($rows),
            $net,
        ));

        if ($dryRun) {
            $this->comment('Dry run — nothing was written. Re-run without --dry-run to apply.');
        }

        return self::SUCCESS;
    }
}
