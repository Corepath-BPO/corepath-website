<?php

namespace App\Console\Commands;

use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use App\Support\LeaveAccrual;
use App\Support\LeaveLedger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Undo accruals granted for a month that had not ended.
 *
 * On 1 September 2026 the run fired at 00:30 Manila, four and a half hours
 * before the fix that taught it to pay for the month behind it reached
 * production. It credited September -- a month two days old -- at the old
 * prorated rate, dating each row 30 September, a day that had not arrived.
 *
 * The rows are the visible half. The damage is the accrual clock: those runs
 * pushed leave_accrued_ytd to September's old target of 7.50, and the fixed
 * schedule puts September at 7.47. The October run would compute a delta of
 * -0.03, take it for "already caught up" and grant nothing, so every employee
 * would silently lose a month and then draw an uneven 0.80 in November.
 *
 * This reverses the premature rows and winds the clock back to the last month
 * that actually ended, leaving the next scheduled run to grant that month
 * normally. leave:realign-accrual cannot do this: the gap is 0.86, an order of
 * magnitude past the rounding tolerance it deliberately refuses to cross.
 */
#[Signature('leave:correct-premature-accrual {--dry-run : Report what would change without writing anything}')]
#[Description('Reverse leave accruals dated to a month that has not ended, and reset the accrual clock.')]
class CorrectPrematureAccrual extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $period = LeaveAccrual::currentPeriod();
        $target = LeaveAccrual::targetForMonth($period->month);

        // Dated past today is the whole definition of the defect: an accrual
        // is earned by working the month, so its date cannot be in the future.
        //
        // The reversal keeps the original row rather than deleting it, so the
        // row stays in range of this query forever. Without the second clause
        // a rerun reverses everything a second time and deducts the credits
        // twice -- so skip any accrual that already carries its reversal.
        $credits = LeaveCredit::query()
            ->where('type', LeaveCreditType::Accrual)
            ->whereDate('effective_date', '>', now()->toDateString())
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('leave_credits as reversals')
                    ->whereColumn('reversals.source_id', 'leave_credits.id')
                    ->where('reversals.source_type', LeaveCredit::class)
                    ->where('reversals.type', LeaveCreditType::Correction->value);
            })
            ->with('employee.user:id,name')
            ->orderBy('id')
            ->get();

        if ($credits->isEmpty()) {
            $this->info('No accruals are dated to a month that has not ended.');

            return self::SUCCESS;
        }

        $rows = [];
        $shortfalls = [];

        foreach ($credits as $credit) {
            $employee = $credit->employee;

            if ($employee === null) {
                continue;
            }

            $name = $employee->user?->name ?? "Employee #{$employee->id}";
            $reversal = round(-1 * (float) $credit->days, 2);
            $balanceBefore = round((float) $employee->leave_balance, 2);

            // The ledger floors a balance at zero, so an employee who has
            // already spent the credit cannot give all of it back. Record what
            // that costs rather than letting it vanish into the arithmetic.
            $applied = max(0.0, round($balanceBefore + $reversal, 2)) - $balanceBefore;
            $applied = round($applied, 2);

            if ($applied !== $reversal) {
                $shortfalls[] = sprintf(
                    '%s: %.2f of the %.2f reversal could not be taken back -- the balance floors at zero.',
                    $name,
                    abs(round($reversal - $applied, 2)),
                    abs($reversal),
                );
            }

            $rows[] = [
                $name,
                $credit->effective_date->toDateString(),
                sprintf('%+.2f', (float) $credit->days),
                sprintf('%+.2f', $applied),
                sprintf('%.2f -> %.2f', $balanceBefore, round($balanceBefore + $applied, 2)),
                sprintf('%.2f -> %.2f', (float) $employee->leave_accrued_ytd, $target),
            ];

            if ($dryRun) {
                continue;
            }

            DB::transaction(function () use ($employee, $credit, $reversal, $period, $target): void {
                LeaveLedger::post(
                    $employee,
                    LeaveCreditType::Correction,
                    $reversal,
                    note: __('Reversal of :note -- granted before the month had ended', [
                        'note' => $credit->note,
                    ]),
                    source: $credit,
                    // The date of the row being undone, not today. A history
                    // sorted by effective date otherwise shows the reversal
                    // above the accrual it reverses, with the two balance
                    // columns contradicting each other.
                    effectiveDate: $credit->effective_date->toDateString(),
                );

                $employee->forceFill([
                    'leave_accrual_year' => $period->year,
                    'leave_accrued_ytd' => $target,
                ])->save();
            });
        }

        $this->table(
            ['Employee', 'Dated', 'Granted', 'Reversed', 'Balance', 'Accrual clock'],
            $rows,
        );

        foreach ($shortfalls as $shortfall) {
            $this->warn($shortfall);
        }

        $this->info(sprintf(
            '%s %d premature accrual(s); clock wound back to %s (%.2f).',
            $dryRun ? 'Would reverse' : 'Reversed',
            count($rows),
            $period->format('F Y'),
            $target,
        ));

        if ($dryRun) {
            $this->comment('Dry run -- nothing was written.');
        }

        return self::SUCCESS;
    }
}
