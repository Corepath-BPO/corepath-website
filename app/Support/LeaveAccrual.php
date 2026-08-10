<?php

namespace App\Support;

use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveAccrual
{
    /**
     * The year-to-date leave credits an employee should have accrued by the
     * end of the given month, prorated toward the annual entitlement.
     *
     * Two decimal places, not one. At one place the December figure was still
     * right, but the gaps between consecutive months came out 0.8, 0.9, 0.8,
     * 0.8, 0.9 -- so a policy of 0.83 a month visibly credited 0.9 in some
     * months. At two places every month is 0.83 or 0.84.
     */
    public static function targetForMonth(int $month): float
    {
        $entitlement = (float) config('leave.annual_entitlement', 10);
        $months = max(1, (int) config('leave.accrual_months', 12));

        return round($entitlement * min($month, $months) / $months, 2);
    }

    /**
     * What a single month of service is worth, for display.
     */
    public static function monthlyRate(): float
    {
        return round(
            (float) config('leave.annual_entitlement', 10) / max(1, (int) config('leave.accrual_months', 12)),
            2,
        );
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
                effectiveDate: $period->endOfMonth()->toDateString(),
            );
        });
    }
}
