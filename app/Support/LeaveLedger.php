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
     * $days is signed: positive earns credits, negative spends them. Spending
     * is floored -- see floor() -- and the row records what was actually
     * applied rather than what was asked for, so deducting 5 days from a
     * 2-day balance is a 2-day movement rather than one that quietly puts the
     * employee into debt.
     *
     * $allowNegative lifts that floor, and only the paths where HR has
     * deliberately decided somebody owes leave pass it: a manual deduction or
     * a correction typed into the adjustment dialog. Approving leave never
     * does, because a balance going negative is a decision to be made on
     * purpose rather than a side effect of a queue being worked through.
     */
    public static function post(
        Employee $employee,
        LeaveCreditType $type,
        float $days,
        ?string $note = null,
        ?Model $source = null,
        ?int $recordedBy = null,
        ?string $effectiveDate = null,
        bool $allowNegative = false,
    ): ?LeaveCredit {
        return DB::transaction(function () use ($employee, $type, $days, $note, $source, $recordedBy, $effectiveDate, $allowNegative): ?LeaveCredit {
            $before = round((float) $employee->leave_balance, 2);
            $requested = round($before + $days, 2);
            $after = $allowNegative ? $requested : self::floor($before, $requested);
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
     * reconciliation -- where the target is known but the delta is not. A
     * negative target is a real one when $allowNegative is passed: leave
     * advanced against credits not yet earned leaves the employee owing, and
     * that has to be sayable.
     */
    public static function setBalance(
        Employee $employee,
        float $balance,
        ?string $note = null,
        ?int $recordedBy = null,
        bool $allowNegative = false,
    ): ?LeaveCredit {
        $target = $allowNegative ? $balance : max(0, $balance);
        $delta = round($target - (float) $employee->leave_balance, 2);

        return self::post(
            $employee,
            LeaveCreditType::Correction,
            $delta,
            $note,
            recordedBy: $recordedBy,
            allowNegative: $allowNegative,
        );
    }

    /**
     * How far a movement is allowed to take the balance down.
     *
     * Zero for anyone in credit. For anyone already owing, their current
     * balance: a floor written as a flat zero would *raise* a negative balance
     * on the next deduction, posting a leave day taken as if it were credits
     * granted. Spending is stopped where it stands; nothing here ever moves a
     * balance the wrong way.
     */
    private static function floor(float $before, float $requested): float
    {
        return max(min(0.0, $before), $requested);
    }
}
