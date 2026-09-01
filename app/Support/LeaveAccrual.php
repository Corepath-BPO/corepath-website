<?php

namespace App\Support;

use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveAccrual
{
    /**
     * The year-to-date leave credits an employee should have accrued by the
     * given month, counted in whole months at the monthly rate.
     *
     * The schedule is flat: every ordinary month is worth exactly the rate the
     * screens promise -- 0.83 -- so nobody reads their history and finds a
     * month that credited something else. Prorating the entitlement instead
     * spread the half-centavo across the year and made some months 0.84, which
     * is arithmetically tidy and reads like a mistake.
     *
     * The final month is the true-up. Twelve months at 0.83 come to 9.96, so
     * December grants whatever is left to land on exactly the annual
     * entitlement rather than quietly ending the year short.
     */
    public static function targetForMonth(int $month): float
    {
        $entitlement = round((float) config('leave.annual_entitlement', 10), 2);
        $months = max(1, (int) config('leave.accrual_months', 12));
        $elapsed = max(0, min($month, $months));

        if ($elapsed >= $months) {
            return $entitlement;
        }

        return min(round(self::monthlyRate() * $elapsed, 2), $entitlement);
    }

    /**
     * What a single month of service is worth -- both for display and for the
     * accrual itself, which grants exactly this every month but the last.
     */
    public static function monthlyRate(): float
    {
        return round(
            (float) config('leave.annual_entitlement', 10) / max(1, (int) config('leave.accrual_months', 12)),
            2,
        );
    }

    /**
     * What a given month actually grants.
     *
     * Flat: every month is worth the rate the screens promise -- 0.83 -- and
     * nothing about the employee changes it. The figure used to be the gap
     * between a running target and whatever the accrual clock happened to
     * hold, which meant a clock left slightly off by an older schedule paid
     * out 0.80 or 0.84 under a header that said 0.83. A month is a month.
     *
     * The final month is the exception, and the only one: eleven months at
     * 0.83 come to 9.13, so December grants the 0.87 that lands the year on
     * exactly the annual entitlement.
     */
    public static function grantForMonth(int $month): float
    {
        $months = max(1, (int) config('leave.accrual_months', 12));

        if ($month < $months) {
            return self::monthlyRate();
        }

        return round(
            round((float) config('leave.annual_entitlement', 10), 2)
                - self::monthlyRate() * ($months - 1),
            2,
        );
    }

    /**
     * The month an accrual run pays for: the one that has just ended.
     *
     * Credits are earned by working the month, so nothing is owed for a month
     * still in progress. The schedule in routes/console.php runs on the first,
     * and what it grants is the month behind it -- on 1 September a staff
     * member is paid for August, dated 31 August. Paying for the month the run
     * is standing in credited days nobody had worked yet and stamped the row
     * with a date that had not arrived.
     */
    public static function currentPeriod(): CarbonInterface
    {
        return now()->startOfMonth()->subMonth();
    }

    /**
     * The credits actually granted by accrual this calendar year.
     *
     * Read off the ledger rather than from employees.leave_accrued_ytd, which
     * is the position of the accrual clock and not a record of anything
     * received. A new hire starts the clock at the current prorated target so
     * they do not earn retroactively, which left their record reading "6.67
     * accrued" beside a balance of zero. This figure is what they were paid.
     */
    public static function accruedThisYear(?Employee $employee): float
    {
        if ($employee === null) {
            return 0.0;
        }

        return round((float) $employee->leaveCredits()
            ->where('type', LeaveCreditType::Accrual)
            ->whereYear('effective_date', now()->year)
            ->sum('days'), 2);
    }

    /**
     * What this employee is owed for months already worked.
     *
     * Zero when they are on schedule. Anyone still on a previous year's clock
     * is owed the whole target for the months elapsed, because their next
     * accrual resets the figure to zero before granting it.
     */
    public static function pendingFor(?Employee $employee): float
    {
        if ($employee === null) {
            return 0.0;
        }

        $period = self::currentPeriod();

        return self::isPaidFor($employee, $period->year, $period->month)
            ? 0.0
            : self::grantForMonth($period->month);
    }

    /**
     * Whether this employee has already been paid for the given month.
     *
     * Two ways to be paid, and both have to be asked. The ledger is the
     * record: an accrual dated that month end which has not since been
     * reversed. The clock covers what predates the ledger -- a new hire is
     * seeded with the target for the months already gone so they do not earn
     * for time before they arrived, and nothing about that appears as a
     * credit. Asking the ledger alone hands every new joiner a month on their
     * first day.
     *
     * Note this decides *whether* to pay, never *how much*: the grant is flat
     * either way. Measuring the amount against the clock is what paid drift
     * out as a month and produced 0.80 under a header promising 0.83.
     */
    private static function isPaidFor(Employee $employee, int $year, int $month): bool
    {
        if (self::hasLedgerAccrualFor($employee, $year, $month)) {
            return true;
        }

        return (int) $employee->leave_accrual_year === $year
            && round((float) $employee->leave_accrued_ytd, 2) >= self::targetForMonth($month);
    }

    /**
     * When credits next land, matching the schedule in routes/console.php.
     *
     * The first of next month, which is when the month now in progress gets
     * paid.
     */
    public static function nextAccrualDate(): CarbonInterface
    {
        return now()->startOfMonth()->addMonth();
    }

    /**
     * Grant an employee this period's leave credit.
     *
     * The period is a month that has ended -- see currentPeriod(). $year is
     * the period's year, not necessarily the current one: the run on 1 January
     * pays for the December behind it and must not reset the clock before
     * granting it.
     *
     * The grant is flat, and what makes running the command twice in a month
     * harmless is the ledger, not arithmetic: a period already carrying an
     * accrual that has not been reversed is simply skipped. Comparing a clock
     * against a target used to serve that purpose, but it also meant anybody
     * whose clock had drifted got the drift paid out as their month.
     *
     * Returns the credit posted, or null when the period is already paid.
     */
    public static function accrue(Employee $employee, int $year, int $month): ?LeaveCredit
    {
        return DB::transaction(function () use ($employee, $year, $month): ?LeaveCredit {
            if (self::isPaidFor($employee, $year, $month)) {
                return null;
            }

            return self::post($employee, $year, $month, advanceClock: true);
        });
    }

    /**
     * Post a month the schedule never recorded.
     *
     * For repairing history by hand, which the scheduled run deliberately
     * will not do: it grants one period, so a month lost to an outage or to a
     * clock wound past it stays lost until somebody grants it on purpose.
     *
     * Unlike accrue() this ignores the clock, because a clock already reading
     * past the month is exactly the situation being repaired -- as it was
     * after the September 2026 reversal, which wound every clock back to
     * August's target and so marked August paid without a ledger row to show
     * for it.
     *
     * The clock is reconciled rather than advanced. Adding the grant on top
     * would push it past the month it stands for and swallow the next one:
     * a clock reading 6.64 for August, advanced by 0.83, reads 7.47 -- which
     * is September's target, and September would then be skipped.
     *
     * The ledger still guards it, so running it twice grants nothing twice.
     */
    public static function backfill(Employee $employee, int $year, int $month): ?LeaveCredit
    {
        return DB::transaction(function () use ($employee, $year, $month): ?LeaveCredit {
            return self::post($employee, $year, $month, advanceClock: false);
        });
    }

    /**
     * Whether the ledger already carries an unreversed accrual for the month.
     */
    public static function hasLedgerAccrualFor(Employee $employee, int $year, int $month): bool
    {
        return $employee->leaveCredits()
            ->where('type', LeaveCreditType::Accrual)
            ->whereDate('effective_date', Carbon::create($year, $month, 1)->endOfMonth()->toDateString())
            ->notReversed()
            ->exists();
    }

    /**
     * Write the month's credit and move the clock with it.
     *
     * $advanceClock says which of the two meanings the clock takes here.
     * A scheduled run adds the grant, because it is paying the next month in
     * sequence. A backfill lifts it only as far as the month's own target,
     * because the clock had already counted that month -- the row is what was
     * missing, not the entitlement.
     */
    private static function post(Employee $employee, int $year, int $month, bool $advanceClock): ?LeaveCredit
    {
        if (self::hasLedgerAccrualFor($employee, $year, $month)) {
            return null;
        }

        if ($employee->leave_accrual_year !== $year) {
            $employee->leave_accrual_year = $year;
            $employee->leave_accrued_ytd = 0;
            $employee->save();
        }

        $grant = self::grantForMonth($month);
        $clock = round((float) $employee->leave_accrued_ytd, 2);

        $employee->forceFill([
            'leave_accrued_ytd' => $advanceClock
                ? round($clock + $grant, 2)
                : max($clock, self::targetForMonth($month)),
        ])->save();

        $period = Carbon::create($year, $month, 1);

        return LeaveLedger::post(
            $employee,
            LeaveCreditType::Accrual,
            $grant,
            note: __('Monthly accrual for :period', ['period' => $period->format('F Y')]),
            // The last day of the month earned -- the day the credit was
            // finished being worked for. The run happens the morning after,
            // so this is always a date that has already passed.
            effectiveDate: $period->endOfMonth()->toDateString(),
        );
    }
}
