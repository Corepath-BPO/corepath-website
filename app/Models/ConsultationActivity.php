<?php

namespace App\Models;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use Database\Factories\ConsultationActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'consultation_id',
    'user_id',
    'action',
    'context',
])]
class ConsultationActivity extends Model
{
    /** @use HasFactory<ConsultationActivityFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ConsultationEvent::class,
            'context' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Consultation, $this>
     */
    public function consultation(): BelongsTo
    {
        return $this->belongsTo(Consultation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The entry as the team reads it. Built at render time from the stored
     * keys so a change of wording also applies to history already on file.
     */
    public function description(): string
    {
        return match ($this->action) {
            ConsultationEvent::StatusChanged => $this->statusDescription(),
            ConsultationEvent::Assigned => $this->assignmentDescription(),
            ConsultationEvent::FollowUpScheduled => $this->followUpDescription(),
            ConsultationEvent::CallBooked, ConsultationEvent::CallRescheduled => $this->callDescription(),
            default => $this->action->label(),
        };
    }

    /**
     * "Call booked for Tue 21 Oct 2026, 10:00am with Ana" -- in the app's zone,
     * which is the one the team reads every other time in.
     */
    private function callDescription(): string
    {
        $context = $this->context ?? [];
        $startsAt = isset($context['starts_at'])
            ? Carbon::parse($context['starts_at'])->setTimezone(config('app.timezone'))->format('D j M Y, g:ia')
            : null;

        return trim($this->action->label()
            .($startsAt ? ' for '.$startsAt : '')
            .(isset($context['host_name']) ? ' with '.$context['host_name'] : ''));
    }

    /**
     * Who caused it. The client has no user row, so they are named rather than
     * left blank.
     */
    public function actorName(): string
    {
        if ($this->actor !== null) {
            return $this->actor->name;
        }

        return $this->action === ConsultationEvent::Submitted ? 'Client' : 'System';
    }

    /**
     * Whether this entry emailed the client, which is the part of the history
     * that cannot be taken back.
     */
    public function notifiedClient(): bool
    {
        return (bool) ($this->context['notified'] ?? false);
    }

    /**
     * Whether the mail this entry sent can be shown back to whoever picks the
     * lead up. Both conditions matter: the event has to have a mailable, and it
     * has to have actually sent it.
     */
    public function hasPreviewableEmail(): bool
    {
        return $this->notifiedClient() && $this->action->previewableMail() !== null;
    }

    /**
     * Rebuilds the mail this entry sent. The receipt renders from fields the
     * client submitted and nobody edits afterwards, so it reads the same today
     * as it did when it left.
     */
    public function renderSentEmail(): string
    {
        $mailable = $this->action->previewableMail();

        abort_if($mailable === null, 404);

        return (new $mailable($this->consultation))->render();
    }

    private function statusDescription(): string
    {
        $from = $this->statusLabel('from');
        $to = $this->statusLabel('to');

        return $from === null
            ? "Status set to {$to}"
            : "Status changed from {$from} to {$to}";
    }

    private function assignmentDescription(): string
    {
        $to = $this->context['to_name'] ?? null;

        // Unassigning is a decision in its own right -- it puts the lead back
        // in the unclaimed pile -- so it reads as an event, not a blank.
        return $to === null ? 'Owner cleared' : "Assigned to {$to}";
    }

    private function followUpDescription(): string
    {
        $date = $this->context['on'] ?? null;

        if ($date === null) {
            return 'Follow-up cleared';
        }

        return 'Follow-up set for '.Carbon::parse($date)->toFormattedDateString();
    }

    private function statusLabel(string $key): ?string
    {
        $value = $this->context[$key] ?? null;

        if ($value === null) {
            return null;
        }

        return ConsultationStatus::tryFrom($value)?->label() ?? $value;
    }
}
