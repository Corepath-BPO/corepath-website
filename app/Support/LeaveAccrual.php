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
     * What the next accrual run will grant this employee.
     *
     * Zero when they are on schedule. Anyone still on a previous year's clock
     * is owed the whole prorated target, because their next accrual resets the
     * figure to zero before granting it.
     */
    public static function pendingFor(?Employee $employee): float
    {
        if ($employee === null) {
            return 0.0;
        }

        $accrued = $employee->leave_accrual_year === (int) now()->year
            ? (float) $employee->leave_accrued_ytd
            : 0.0;

        return max(0.0, round(self::targetForMonth((int) now()->month) - $accrued, 2));
    }

    /**
     * When credits next land, matching the schedule in routes/console.php.
     */
    public static function nextAccrualDate(): CarbonInterface
    {
        return now()->startOfMonth()->addMonth();
    }

    /**
     * Bring an employee's accrual up to the prorated target for the given
     * period, posting the difference to their ledger.
     *
     * Returns the credit posted, or null when they are already caught up --
     * which is what makes running the command twice in a month harmless.
     */
    public static function accrue(Employee $employee, int $year, int $month): ?LeaveCredit
    {
        return DB::transaction(function () use ($employee, $year, $month): ?LeaveCredit {
            if ($employee->leave_accrual_year !== $year) {
                $employee->leave_accrual_year = $year;
                $employee->leave_accrued_ytd = 0;
                $employee->save();
            }

            $target = self::targetForMonth($month);
            $delta = round($target - (float) $employee->leave_accrued_ytd, 2);

            if ($delta <= 0) {
                return null;
            }

            $employee->forceFill(['leave_accrued_ytd' => $target])->save();

            $period = Carbon::create($year, $month, 1);

            return LeaveLedger::post(
                $employee,
                LeaveCreditType::Accrual,
                $delta,
                note: __('Monthly accrual for :period', ['period' => $period->format('F Y')]),
                // The first of the period, which is when the schedule in
                // routes/console.php grants it. Dating the row to the end of
                // the month stamped credits already sitting in the balance
                // with a date that had not arrived yet, and contradicted the
                // "next accrual on the 1st" line on the same screen.
                effectiveDate: $period->toDateString(),
            );
        });
    }
}
