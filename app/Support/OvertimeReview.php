<?php

namespace App\Support;

use App\Enums\OvertimeStatus;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\OvertimeReviewed;

/**
 * Deciding an overtime request.
 *
 * Kept out of the controllers because two of them reach it: a supervisor from
 * their own queue and HR from the admin one. The decision must be recorded
 * identically whichever screen it was made on.
 */
final class OvertimeReview
{
    public static function approve(OvertimeRequest $overtime, User $decidedBy, ?string $note = null): void
    {
        self::decide($overtime, $decidedBy, OvertimeStatus::Approved, $note);
    }

    public static function reject(OvertimeRequest $overtime, User $decidedBy, ?string $note = null): void
    {
        self::decide($overtime, $decidedBy, OvertimeStatus::Rejected, $note);
    }

    /**
     * Hand approved hours to payroll.
     *
     * Deliberately not a status: the request stays "Approved" and gains a
     * stamp, so the answer the employee was given never changes underneath
     * them. Only approved hours can be stamped -- there is nothing to pay on
     * anything else.
     */
    public static function markPayrollProcessed(OvertimeRequest $overtime, User $processedBy): void
    {
        if ($overtime->status !== OvertimeStatus::Approved) {
            return;
        }

        $overtime->update([
            'payroll_processed_at' => now(),
            'payroll_processed_by' => $processedBy->id,
        ]);
    }

    /**
     * Undo the payroll stamp, for hours ticked off by mistake.
     */
    public static function clearPayrollProcessed(OvertimeRequest $overtime): void
    {
        $overtime->update([
            'payroll_processed_at' => null,
            'payroll_processed_by' => null,
        ]);
    }

    private static function decide(
        OvertimeRequest $overtime,
        User $decidedBy,
        OvertimeStatus $status,
        ?string $note,
    ): void {
        $overtime->update([
            'status' => $status,
            'review_note' => $note,
            'reviewed_by' => $decidedBy->id,
            'reviewed_at' => now(),
        ]);

        $overtime->user->notify(new OvertimeReviewed($overtime));
    }
}
