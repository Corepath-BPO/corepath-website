<?php

namespace App\Policies;

use App\Enums\Module;
use App\Models\Employee;
use App\Models\KpiReview;
use App\Models\User;

/**
 * Who may see and act on a KPI review.
 *
 * Two parties, and no others: the employee it concerns, and HR. Deliberately
 * narrower than the 201 File, which any admin who can open a staff record may
 * read -- being able to see somebody's file is not the same as being entitled
 * to read how they were judged.
 *
 * Every controller that touches a review authorises through here, so this is
 * the one place the lock has to hold. If the circle needs to widen -- an
 * operations lead, a named officer -- it widens in manage() and nowhere else.
 *
 * Note what this class does NOT decide: whether the employee sees HR's
 * ratings on a draft. That is a shaping question, answered once in
 * App\Support\KpiReviewPayload, because the employee is entitled to open a
 * draft -- it is where they self-assess -- just not to read HR's half of it.
 */
class KpiReviewPolicy
{
    /**
     * Whether this user is one of the people who administers reviews.
     */
    public function manage(User $user): bool
    {
        return $user->canAccessModule(Module::Hr);
    }

    /**
     * Whether this user may see the reviews kept on this employee.
     *
     * The employee themself, or HR. An admin without HR access is not on the
     * list, deliberately: Inventory and Recruitment have no business here.
     */
    public function viewFileOf(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id || $this->manage($user);
    }

    public function view(User $user, KpiReview $review): bool
    {
        return $this->viewFileOf($user, $review->employee);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function score(User $user, KpiReview $review): bool
    {
        return $this->manage($user) && $review->status->isEditable();
    }

    public function release(User $user, KpiReview $review): bool
    {
        return $this->manage($user) && $review->isDraft();
    }

    public function delete(User $user, KpiReview $review): bool
    {
        return $this->manage($user);
    }

    /**
     * Only the employee it concerns may rate themselves, once, while the
     * review is still open.
     *
     * HR filling in a self-assessment on somebody's behalf would make the
     * column worthless -- it exists precisely to record a second opinion.
     */
    public function selfAssess(User $user, KpiReview $review): bool
    {
        return $review->employee->user_id === $user->id
            && $review->isDraft()
            && ! $review->isSelfAssessed();
    }

    /**
     * Only the employee it concerns may say they have seen it.
     *
     * HR confirming on someone's behalf would make the record worthless as
     * evidence that it was received.
     */
    public function acknowledge(User $user, KpiReview $review): bool
    {
        return $review->employee->user_id === $user->id
            && $review->status->revealsScores()
            && ! $review->isAcknowledged();
    }
}
