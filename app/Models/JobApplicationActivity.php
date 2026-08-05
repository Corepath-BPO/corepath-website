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

    /**
     * Whether the mail this entry sent can be shown back to a reviewer.
     *
     * Both conditions matter: the event has to be one that has a mailable, and
     * it has to have actually sent it -- a status change to Hired emails
     * nobody, and offering to preview a mail that never left would be a lie.
     */
    public function hasPreviewableEmail(): bool
    {
        return $this->notifiedApplicant() && $this->action->previewableMail() !== null;
    }

    /**
     * Rebuilds the mail this entry sent, as it was sent.
     *
     * A status email renders from the application's status, which has usually
     * moved on since. The snapshot is unsaved and exists only for rendering,
     * so a reviewer previewing an old rejection sees the rejection rather than
     * whatever the candidate's status says today.
     */
    public function renderSentEmail(): string
    {
        $mailable = $this->action->previewableMail();

        abort_if($mailable === null, 404);

        $application = $this->jobApplication;

        if ($this->action === ApplicationActivity::StatusChanged) {
            $status = ApplicationStatus::tryFrom($this->context['to'] ?? '');

            abort_if($status === null, 404);

            $application = clone $application;
            $application->status = $status;
        }

        return (new $mailable($application))->render();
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
