<?php

namespace App\Models;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\DueProcessStage;
use App\Enums\DueProcessStatus;
use App\Enums\OffenseLevel;
use App\Enums\ProbablePenalty;
use App\Enums\ReplyOutcome;
use App\Enums\SuspensionLength;
use Carbon\CarbonInterface;
use Database\Factories\DisciplinaryRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;

#[Fillable([
    'employee_id',
    'control_number',
    'incident_date',
    'incident_end_date',
    'reported_on',
    'evidence_sources',
    'evidence_other',
    'reference_details',
    'incident_location',
    'offense',
    'action',
    'suspension_length',
    'probable_violations',
    'violation_other',
    'policy_provisions',
    'violation_types',
    'probable_penalty',
    'probable_penalty_detail',
    'description',
    'corrective_action',
    'effective_on',
    'hearing_on',
    'procedurally_compliant',
    'issued_by',
])]
class DisciplinaryRecord extends Model
{
    /**
     * Calendar days the employee has to explain in writing, counted from the
     * day the notice was issued, as the Notice to Explain states.
     */
    public const int REPLY_WINDOW_DAYS = 5;

    /** @use HasFactory<DisciplinaryRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'incident_date' => 'date:Y-m-d',
            'incident_end_date' => 'date:Y-m-d',
            'reported_on' => 'date:Y-m-d',
            'effective_on' => 'date:Y-m-d',
            'hearing_on' => 'date:Y-m-d',
            'procedurally_compliant' => 'boolean',
            'violation_types' => 'array',
            'offense' => DisciplinaryOffense::class,
            'offense_level' => OffenseLevel::class,
            'action' => DisciplinaryAction::class,
            'suspension_length' => SuspensionLength::class,
            'evidence_sources' => 'array',
            'probable_violations' => 'array',
            'probable_penalty' => ProbablePenalty::class,
            'acknowledged_at' => 'datetime',
            'replied_at' => 'datetime',
            'review_outcome' => ReplyOutcome::class,
            'reviewed_at' => 'datetime',
            'decision_acknowledged_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A notice always carries a control number. One typed on the form is
        // kept; a blank one keeps the number the record already had, or is
        // given the next of the day it was filed.
        static::saving(function (DisciplinaryRecord $record): void {
            if (filled($record->control_number)) {
                return;
            }

            $record->control_number = $record->getOriginal('control_number')
                ?? self::nextControlNumber($record->created_at ?? now());
        });
    }

    /**
     * The next number in the company's format, ER-MMDDYYYY-DA001: the filing
     * date, then a three-digit count that starts again each day.
     */
    public static function nextControlNumber(CarbonInterface $filedOn): string
    {
        $prefix = "ER-{$filedOn->format('mdY')}-DA";

        $last = self::query()
            ->where('control_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->pluck('control_number')
            ->map(fn (string $number): int => (int) substr($number, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Newest incident first. Two filed for the same day keep a stable order.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeInFileOrder(Builder $query): void
    {
        $query->orderByDesc('incident_date')->orderByDesc('id');
    }

    /**
     * The employee has replied and HR has not yet concluded on it.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeAwaitingReview(Builder $query): void
    {
        $query->whereNotNull('replied_at')->whereNull('reviewed_at');
    }

    /**
     * Something the employee has not yet confirmed receiving: the Notice to
     * Explain, HR's decision once it is issued, or a file HR has put on it.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeUnacknowledged(Builder $query): void
    {
        $query->where(fn (Builder $unconfirmed) => $unconfirmed
            ->whereNull('acknowledged_at')
            ->orWhere(fn (Builder $decision) => $decision
                ->whereNotNull('reviewed_at')
                ->whereNull('decision_acknowledged_at'))
            ->orWhereHas('attachments', fn (Builder $files) => $files
                ->where('is_reply', false)
                ->whereNull('acknowledged_at')));
    }

    /**
     * Still waiting on the employee: a notice not yet acknowledged, or still
     * owed the written explanation it asks for. Acknowledging alone does not
     * clear it.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(fn (Builder $waiting) => $waiting
            ->unacknowledged()
            ->orWhere(fn (Builder $unanswered) => $unanswered
                ->whereNull('replied_at')
                ->where('action', '!=', DisciplinaryAction::Termination->value)));
    }

    /**
     * Not yet closed: still waiting on the employee, answered and still
     * waiting on HR's conclusion, or concluded and the decision not yet
     * acknowledged. A termination closes once acknowledged, as it asks for
     * no reply and is itself the decision.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeUnresolved(Builder $query): void
    {
        $query->where(fn (Builder $open) => $open
            ->whereNull('acknowledged_at')
            ->orWhere(fn (Builder $unconcluded) => $unconcluded
                ->whereNull('decision_acknowledged_at')
                ->where('action', '!=', DisciplinaryAction::Termination->value)));
    }

    /**
     * Whether the employee has confirmed they have seen it.
     */
    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    /**
     * Records the employee's confirmation. The first one is the one that
     * counts, so a second visit does not move the date.
     */
    public function acknowledge(): void
    {
        if ($this->isAcknowledged()) {
            return;
        }

        $this->forceFill(['acknowledged_at' => now()])->save();
        $this->acknowledgeFiles();
    }

    /**
     * HR's files on the record that the employee has not yet confirmed
     * receiving.
     *
     * @return HasMany<DisciplinaryRecordAttachment, $this>
     */
    public function unacknowledgedFiles(): HasMany
    {
        return $this->attachments()->where('is_reply', false)->whereNull('acknowledged_at');
    }

    /**
     * Acknowledging the notice or the decision covers the files on the record
     * at that moment: they were in the dialog the employee acknowledged.
     */
    private function acknowledgeFiles(): void
    {
        $this->unacknowledgedFiles()->update(['acknowledged_at' => now()]);
    }

    /**
     * Whether the employee has confirmed receiving HR's decision, the second
     * of the twin notices.
     */
    public function isDecisionAcknowledged(): bool
    {
        return $this->decision_acknowledged_at !== null;
    }

    /**
     * HR has decided and the employee has not yet confirmed receiving it.
     */
    public function awaitsDecisionAcknowledgement(): bool
    {
        return $this->isReviewed() && ! $this->isDecisionAcknowledged();
    }

    /**
     * Records the employee's receipt of the decision. As with the notice, the
     * first confirmation is the one that counts.
     */
    public function acknowledgeDecision(): void
    {
        if ($this->isDecisionAcknowledged()) {
            return;
        }

        $this->forceFill(['decision_acknowledged_at' => now()])->save();
        $this->acknowledgeFiles();
    }

    /**
     * Whether the employee is still to send their written explanation.
     */
    public function awaitsReply(): bool
    {
        return $this->action->expectsReply() && ! $this->hasReplied();
    }

    public function hasReplied(): bool
    {
        return $this->replied_at !== null;
    }

    public function isReviewed(): bool
    {
        return $this->reviewed_at !== null;
    }

    /**
     * The last day for the written explanation, or null for a record that
     * asks for none.
     */
    public function explanationDueOn(): ?CarbonInterface
    {
        if (! $this->action->expectsReply()) {
            return null;
        }

        return $this->created_at->copy()->startOfDay()->addDays(self::REPLY_WINDOW_DAYS);
    }

    /**
     * Closed exactly when scopeUnresolved() stops matching: acknowledged, and
     * either HR's decision acknowledged too or a termination, which asks for
     * no reply.
     */
    public function isClosed(): bool
    {
        return $this->isAcknowledged()
            && ($this->isDecisionAcknowledged() || ! $this->action->expectsReply());
    }

    /**
     * The day the last of what closed it happened.
     */
    public function closedAt(): ?CarbonInterface
    {
        if (! $this->isClosed()) {
            return null;
        }

        return collect([$this->acknowledged_at, $this->reviewed_at, $this->decision_acknowledged_at])->filter()->max();
    }

    public function dueProcessStage(): DueProcessStage
    {
        return match (true) {
            $this->isReviewed() || ! $this->action->expectsReply() => DueProcessStage::DecisionIssued,
            $this->hasReplied() => DueProcessStage::ExplanationReceived,
            default => DueProcessStage::NoticeIssued,
        };
    }

    /**
     * Who the case is waiting on today. A reply past the deadline is overdue
     * until it arrives; a decision the employee has not yet acknowledged
     * keeps the case open.
     */
    public function dueProcessStatus(): DueProcessStatus
    {
        if ($this->isClosed()) {
            return DueProcessStatus::Closed;
        }

        if ($this->awaitsReply()) {
            return today()->greaterThan($this->explanationDueOn())
                ? DueProcessStatus::Overdue
                : DueProcessStatus::AwaitingExplanation;
        }

        if ($this->hasReplied() && ! $this->isReviewed()) {
            return DueProcessStatus::ForDecision;
        }

        return DueProcessStatus::AwaitingAcknowledgment;
    }

    /**
     * Whole days from the notice to its close, or to today while open.
     */
    public function daysOpen(): int
    {
        $until = $this->closedAt() ?? now();

        return (int) $this->created_at->copy()->startOfDay()->diffInDays($until->copy()->startOfDay());
    }

    /**
     * When it happened, as the Notice to Explain writes it: "Oct 1, 2026" for
     * one day, "Oct 1–15, 2026" within a month, "Sep 28 – Oct 3, 2026" across
     * months, and both years in full across a new year.
     */
    public function incidentPeriod(): string
    {
        $start = $this->incident_date;
        $end = $this->incident_end_date;

        if ($end === null || $end->isSameDay($start)) {
            return $start->toFormattedDateString();
        }

        if ($start->isSameMonth($end)) {
            return "{$start->format('M j')}–{$end->format('j, Y')}";
        }

        if ($start->isSameYear($end)) {
            return "{$start->format('M j')} – {$end->toFormattedDateString()}";
        }

        return "{$start->toFormattedDateString()} – {$end->toFormattedDateString()}";
    }

    /**
     * The decision in one line -- "Suspension (1–3 days)", or just the action.
     */
    public function actionLabel(): string
    {
        if ($this->action->isServedForATime() && $this->suspension_length !== null) {
            return "{$this->action->label()} ({$this->suspension_length->label()})";
        }

        return $this->action->label();
    }

    /**
     * Stores an upload on the private disk and hangs it off this record.
     */
    public function attachFile(UploadedFile $file, ?string $title = null, bool $isReply = false): DisciplinaryRecordAttachment
    {
        return $this->attachments()->create([
            'is_reply' => $isReply,
            'title' => $title,
            'file_path' => $file->store('disciplinary-records', 'local'),
            'original_name' => $file->getClientOriginalName(),
            // Detected from the bytes, not what the uploader's browser
            // claimed: the preview route decides what renders inline from it.
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Who in HR concluded on the employee's reply.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return HasMany<DisciplinaryRecordAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(DisciplinaryRecordAttachment::class);
    }
}
