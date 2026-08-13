<?php

namespace App\Policies;

use App\Enums\Module;
use App\Models\Employee;
use App\Models\PerformanceEvaluation;
use App\Models\User;

/**
 * Who may see and act on a performance appraisal.
 *
 * Two parties, and no others: the employee it concerns, and HR. Deliberately
 * narrower than the 201 File, which any admin who can open a staff record may
 * read -- being able to see somebody's file is not the same as being entitled
 * to read how they were judged and what was recommended about their job.
 *
 * Note what this class does NOT decide: whether the employee sees HR's ratings
 * on a draft. That is a shaping question, answered once in
 * App\Support\EvaluationPayload, because the employee is entitled to open a
 * draft -- it is where they self-assess -- just not to read HR's half of it.
 */
class PerformanceEvaluationPolicy
{
    public function manage(User $user): bool
    {
        return $user->canAccessModule(Module::Hr);
    }

    /**
     * The employee themself, or HR. An admin without HR access is not on the
     * list, deliberately: Inventory and Recruitment have no business here.
     */
    public function viewFileOf(User $user, Employee $employee): bool
    {
        return $employee->user_id === $user->id || $this->manage($user);
    }

    public function view(User $user, PerformanceEvaluation $evaluation): bool
    {
        return $this->viewFileOf($user, $evaluation->employee);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function score(User $user, PerformanceEvaluation $evaluation): bool
    {
        return $this->manage($user) && $evaluation->status->isEditable();
    }

    public function release(User $user, PerformanceEvaluation $evaluation): bool
    {
        return $this->manage($user) && $evaluation->isDraft();
    }

    public function delete(User $user, PerformanceEvaluation $evaluation): bool
    {
        return $this->manage($user);
    }

    /**
     * Only the employee it concerns may rate themselves, once, while the
     * appraisal is still open.
     *
     * HR filling in a self-assessment on somebody's behalf would make the
     * column worthless -- it exists precisely to record a second opinion.
     */
    public function selfAssess(User $user, PerformanceEvaluation $evaluation): bool
    {
        return $evaluation->employee->user_id === $user->id
            && $evaluation->isDraft()
            && ! $evaluation->isSelfAssessed();
    }

    /**
     * Only the employee it concerns may say they have seen it.
     *
     * HR confirming on someone's behalf would make the record worthless as
     * evidence that it was received.
     */
    public function acknowledge(User $user, PerformanceEvaluation $evaluation): bool
    {
        return $evaluation->employee->user_id === $user->id
            && $evaluation->status->revealsScores()
            && ! $evaluation->isAcknowledged();
    }
}
