<?php

namespace App\Support;

use App\Enums\LeaveCreditType;
use App\Models\Employee;
use App\Models\LeaveCredit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The one way an employee's leave balance changes.
 *
 * Every path -- monthly accrual, an approved paid leave, a cash-out, an HR
 * adjustment -- posts through here, so the ledger can never disagree with the
 * running total on the employee record. Update employees.leave_balance
 * directly and the history silently develops a hole.
 */
class LeaveLedger
{
    /**
     * Post a movement and move the balance with it.
     *
     * $days is signed: positive earns credits, negative spends them. The
     * balance is floored at zero, and the row records what was actually
     * applied rather than what was asked for -- deducting 5 days from a
     * 2-day balance is a 2-day movement, not a 5-day one that leaves the
     * employee owing.
     */
    public static function post(
        Employee $employee,
        LeaveCreditType $type,
        float $days,
        ?string $note = null,
        ?Model $source = null,
        ?int $recordedBy = null,
        ?string $effectiveDate = null,
    ): ?LeaveCredit {
        return DB::transaction(function () use ($employee, $type, $days, $note, $source, $recordedBy, $effectiveDate): ?LeaveCredit {
            $before = round((float) $employee->leave_balance, 2);
            $after = max(0, round($before + $days, 2));
            $applied = round($after - $before, 2);

            if ($applied === 0.0) {
                return null;
            }

            $employee->forceFill(['leave_balance' => $after])->save();

            $credit = new LeaveCredit([
                'employee_id' => $employee->id,
                'type' => $type,
                'days' => $applied,
                'balance_before' => $before,
                'balance_after' => $after,
                'effective_date' => $effectiveDate ?? now()->toDateString(),
                'note' => $note,
                'recorded_by' => $recordedBy,
            ]);

            if ($source !== null) {
                $credit->source()->associate($source);
            }

            $credit->save();

            return $credit;
        });
    }

    /**
     * Set the balance to an exact figure, posting the difference.
     *
     * For fixing a number that drifted -- a migration, a payroll
     * reconciliation -- where the target is known but the delta is not.
     */
    public static function setBalance(
        Employee $employee,
        float $balance,
        ?string $note = null,
        ?int $recordedBy = null,
    ): ?LeaveCredit {
        $delta = round(max(0, $balance) - (float) $employee->leave_balance, 2);

        return self::post($employee, LeaveCreditType::Correction, $delta, $note, recordedBy: $recordedBy);
    }
}
