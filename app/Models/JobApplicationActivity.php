<?php

namespace App\Models;

use App\Enums\ApplicationActivity;
use App\Enums\ApplicationStatus;
use Database\Factories\JobApplicationActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'job_application_id',
    'user_id',
    'action',
    'context',
])]
class JobApplicationActivity extends Model
{
    /** @use HasFactory<JobApplicationActivityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ApplicationActivity::class,
            'context' => 'array',
        ];
    }

    /**
     * @return BelongsTo<JobApplication, $this>
     */
    public function jobApplication(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The entry as a reviewer reads it. Built at render time from the stored
     * keys so a change of wording also applies to history already on file.
     */
    public function description(): string
    {
        if ($this->action !== ApplicationActivity::StatusChanged) {
            return $this->action->label().$this->screeningDetail();
        }

        $from = $this->statusLabel('from');
        $to = $this->statusLabel('to');

        return $from === null
            ? "Status set to {$to}"
            : "Status changed from {$from} to {$to}";
    }

    /**
     * Who caused it. The applicant and the screening queue have no user row,
     * so they are named rather than left blank.
     */
    public function actorName(): string
    {
        if ($this->actor !== null) {
            return $this->actor->name;
        }

        return $this->action === ApplicationActivity::Submitted ? 'Applicant' : 'System';
    }

    /**
     * Whether this entry emailed the applicant, which is the part of the
     * history that cannot be taken back.
     */
    public function notifiedApplicant(): bool
    {
        return (bool) ($this->context['notified'] ?? false);
    }

    private function screeningDetail(): string
    {
        $score = $this->context['fit_score'] ?? null;

        return $score === null ? '' : " — fit score {$score}";
    }

    private function statusLabel(string $key): ?string
    {
        $value = $this->context[$key] ?? null;

        if ($value === null) {
            return null;
        }

        return ApplicationStatus::tryFrom($value)?->label() ?? $value;
    }
}
