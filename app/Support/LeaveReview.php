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
    public static function approve(
        LeaveRequest $leave,
        User $decidedBy,
        LeavePayStatus $payStatus,
        ?string $note = null,
    ): void {
        $employee = $leave->user->employee;

        // Paid leave draws down the employee's leave balance; unpaid leave does not.
        $deducts = $payStatus === LeavePayStatus::WithPay && $employee !== null;
        $balanceBefore = $employee?->leave_balance;

        $leave->update([
            'status' => LeaveStatus::Approved,
            'pay_status' => $payStatus,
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
                -$leave->days,
                note: __(':type, :start to :end', [
                    'type' => $leave->leave_type->label(),
                    'start' => $leave->start_date->toFormattedDateString(),
                    'end' => $leave->end_date->toFormattedDateString(),
                ]),
                source: $leave,
                recordedBy: $decidedBy->id,
                effectiveDate: $leave->start_date->toDateString(),
                allowNegative: true,
            );

            $leave->update(['leave_balance_after' => $employee->refresh()->leave_balance]);
        }

        $leave->user->notify(new LeaveReviewed($leave));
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
