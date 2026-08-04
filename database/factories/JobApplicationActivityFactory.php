<?php

namespace Database\Factories;

use App\Enums\ApplicationActivity;
use App\Enums\ApplicationStatus;
use App\Models\JobApplication;
use App\Models\JobApplicationActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JobApplicationActivity>
 */
class JobApplicationActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_application_id' => JobApplication::factory(),
            'user_id' => User::factory(),
            'action' => ApplicationActivity::NoteAdded,
            'context' => null,
        ];
    }

    /**
     * The applicant's own submission, which has no signed-in actor.
     */
    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'user_id' => null,
            'action' => ApplicationActivity::Submitted,
        ]);
    }

    public function statusChanged(
        ApplicationStatus $from = ApplicationStatus::New,
        ApplicationStatus $to = ApplicationStatus::Shortlisted,
        bool $notified = true,
    ): static {
        return $this->state(fn (): array => [
            'action' => ApplicationActivity::StatusChanged,
            'context' => ['from' => $from->value, 'to' => $to->value, 'notified' => $notified],
        ]);
    }
}
