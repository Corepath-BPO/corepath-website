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
            default => $this->action->label(),
        };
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
