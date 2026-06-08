<?php

namespace App\Support;

use App\Models\Employee;

class LeaveAccrual
{
    /**
     * The year-to-date leave credits an employee should have accrued by the
     * end of the given month, prorated toward the annual entitlement.
     */
    public static function targetForMonth(int $month): float
    {
        $entitlement = (float) config('leave.annual_entitlement', 10);
        $months = max(1, (int) config('leave.accrual_months', 12));

        return round($entitlement * min($month, $months) / $months, 1);
    }

    /**
     * Bring an employee's accrual up to the prorated target for the given
     * period, granting the difference to their balance. Returns true when a
     * change was made. Does not persist — the caller saves.
     */
    public static function accrue(Employee $employee, int $year, int $month): bool
    {
        if ($employee->leave_accrual_year !== $year) {
            $employee->leave_accrual_year = $year;
            $employee->leave_accrued_ytd = 0;
        }

        $target = self::targetForMonth($month);
        $delta = round($target - (float) $employee->leave_accrued_ytd, 1);

        if ($delta <= 0) {
            return $employee->isDirty();
        }

        $employee->leave_balance = round((float) $employee->leave_balance + $delta, 1);
        $employee->leave_accrued_ytd = $target;

        return true;
    }
}
