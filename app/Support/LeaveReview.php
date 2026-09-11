<?php

namespace App\Support;

use App\Enums\LeaveCreditType;
use App\Enums\LeavePayStatus;
use App\Enums\LeaveStatus;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveReviewed;

/**
 * Deciding a leave application.
 *
 * Kept out of the controllers because two of them now reach it: HR from the
 * admin queue, and a supervisor from their own. Approving draws credits down
 * through the ledger, and that must happen identically whichever screen the
 * decision was made on.
 */
final class LeaveReview
{
    /**
     * $chargedDays is what HR decided to draw from the balance, which is not
     * always what was filed: a holiday inside the range, or a day the
     * employee ended up working, is a day the leave should not cost them.
     * Null charges the filed days. The filed days are never rewritten -- the
     * application keeps saying what was asked for, and `charged_days` says
     * what it cost.
     */
    public static function approve(
        LeaveRequest $leave,
        User $decidedBy,
        LeavePayStatus $payStatus,
        ?string $note = null,
        ?float $chargedDays = null,
    ): void {
        $employee = $leave->user->employee;

        $charged = round($chargedDays ?? $leave->days, 2);

        // Paid leave draws down the employee's leave balance; unpaid leave does not.
        $deducts = $payStatus === LeavePayStatus::WithPay && $employee !== null;
        $balanceBefore = $employee?->leave_balance;

        $leave->update([
            'status' => LeaveStatus::Approved,
            'pay_status' => $payStatus,
            // Recorded on every paid approval, not only the overridden ones,
            // so "what did this leave cost?" is answerable from the row
            // rather than by knowing which rule was in force that month.
            // Unpaid leave charges nothing and says so with a null.
            'charged_days' => $payStatus === LeavePayStatus::WithPay ? $charged : null,
            'review_note' => $note,
            'leave_balance_before' => $balanceBefore,
            'leave_balance_after' => $balanceBefore,
            'reviewed_by' => $decidedBy->id,
            'reviewed_at' => now(),
        ]);

        if ($deducts) {
            // Posted through the ledger so the deduction is traceable back to
            // this application rather than appearing as an unexplained drop.
            //
            // Allowed past the floor: approving five days with pay against a
            // two-day balance means five days were taken and five days are
            // owed. Clipping the deduction to the two on hand left the record
            // claiming the whole leave was paid from credits that never
            // existed. The employee earns the rest back a month at a time.
            LeaveLedger::post(
                $employee,
                LeaveCreditType::LeaveTaken,
                -$charged,
                note: self::ledgerNote($leave, $charged),
                source: $leave,
                recordedBy: $decidedBy->id,
                effectiveDate: $leave->start_date->toDateString(),
                allowNegative: true,
            );

            $leave->update(['leave_balance_after' => $employee->refresh()->leave_balance]);
        }

        $leave->user->notify(new LeaveReviewed($leave));
    }

    /**
     * What the ledger row says this movement was.
     *
     * When HR charged fewer days than were filed, the note has to carry the
     * difference: a five-day leave sitting against a four-day deduction reads
     * as a bug in the ledger otherwise, and the reason lives in the remarks
     * on a screen the ledger does not link to.
     */
    private static function ledgerNote(LeaveRequest $leave, float $charged): string
    {
        $note = __(':type, :start to :end', [
            'type' => $leave->leave_type->label(),
            'start' => $leave->start_date->toFormattedDateString(),
            'end' => $leave->end_date->toFormattedDateString(),
        ]);

        if (round($charged, 2) === round($leave->days, 2)) {
            return $note;
        }

        return $note.' '.__('(charged :charged of :filed days filed)', [
            'charged' => number_format($charged, 2),
            'filed' => $leave->formattedDays(),
        ]);
    }

    public static function reject(LeaveRequest $leave, User $decidedBy, ?string $note = null): void
    {
        $leave->update([
            'status' => LeaveStatus::Rejected,
            'pay_status' => null,
            'review_note' => $note,
            'reviewed_by' => $decidedBy->id,
            'reviewed_at' => now(),
        ]);

        $leave->user->notify(new LeaveReviewed($leave));
    }
}
