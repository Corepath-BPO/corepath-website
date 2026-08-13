<?php

namespace App\Policies;

use App\Enums\Module;
use App\Models\Competency;
use App\Models\User;

/**
 * Who may define what everyone is appraised on.
 *
 * HR, and nobody else. Everyone else is measured against the list: an employee
 * sees the competencies on their own appraisal, which is the point of writing
 * them down. Defining the yardstick is a different act from being held to it,
 * and only one of them needs a lock.
 */
class CompetencyPolicy
{
    public function manage(User $user): bool
    {
        return $user->canAccessModule(Module::Hr);
    }

    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Competency $competency): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Competency $competency): bool
    {
        return $this->manage($user);
    }
}
