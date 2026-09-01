<?php

namespace App\Console\Commands;

use App\Enums\EmploymentStatus;
use App\Models\Employee;
use App\Support\LeaveAccrual;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Grant a month the schedule never recorded.
 *
 * The scheduled run pays one period and only the period behind it, so a month
 * lost to an outage -- or to a clock wound past it, as the September 2026
 * reversal left August -- stays unpaid until somebody says so deliberately.
 * That deliberateness is the point: back-paying automatically is how a run
 * that fires twice, or late, quietly grants a year.
 *
 * Safe to repeat: the ledger decides, so a month already carrying an
 * unreversed accrual is skipped.
 */
#[Signature('leave:grant-month {period : The month to grant, as YYYY-MM} {--dry-run : Report what would change without writing anything}')]
#[Description('Grant one month of leave credits that the scheduled run never recorded.')]
class GrantLeaveMonth extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $period = $this->parsePeriod();

        if ($period === null) {
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $grant = LeaveAccrual::grantForMonth($period->month);

        $rows = [];

        Employee::query()
            ->where('employment_status', EmploymentStatus::Active)
            ->with('user:id,name')
            ->orderBy('id')
            ->chunkById(200, function ($employees) use ($period, $grant, $dryRun, &$rows): void {
                foreach ($employees as $employee) {
                    if (LeaveAccrual::hasLedgerAccrualFor($employee, $period->year, $period->month)) {
                        continue;
                    }

                    $rows[] = [
                        $employee->user?->name ?? "Employee #{$employee->id}",
                        number_format((float) $employee->leave_balance, 2),
                        sprintf('%+.2f', $grant),
                        number_format((float) $employee->leave_balance + $grant, 2),
                    ];

                    if (! $dryRun) {
                        LeaveAccrual::backfill($employee, $period->year, $period->month);
                    }
                }
            });

        if ($rows === []) {
            $this->info(sprintf('Every active staff member already has %s in the ledger.', $period->format('F Y')));

            return self::SUCCESS;
        }

        $this->table(['Employee', 'Balance', 'Grant', 'New balance'], $rows);

        $this->info(sprintf(
            '%s %s to %d staff, dated %s.',
            $dryRun ? 'Would grant' : 'Granted',
            $period->format('F Y'),
            count($rows),
            $period->copy()->endOfMonth()->toDateString(),
        ));

        if ($dryRun) {
            $this->comment('Dry run -- nothing was written.');
        }

        return self::SUCCESS;
    }

    /**
     * The month to grant, refusing one that has not finished.
     */
    private function parsePeriod(): ?Carbon
    {
        $raw = (string) $this->argument('period');

        if (preg_match('/^\d{4}-\d{2}$/', $raw) !== 1) {
            $this->error('Give the period as YYYY-MM, for example 2026-08.');

            return null;
        }

        $period = Carbon::createFromFormat('Y-m-d', $raw.'-01')->startOfMonth();

        // Credits are earned by working the month. Granting one still running
        // is the defect this whole area was repaired for.
        if ($period->greaterThanOrEqualTo(now()->startOfMonth())) {
            $this->error(sprintf('%s has not ended yet.', $period->format('F Y')));

            return null;
        }

        return $period;
    }
}
