<?php

namespace App\Models;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\OffenseLevel;
use App\Enums\ReplyOutcome;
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
    'incident_date',
    'offense',
    'offense_level',
    'action',
    'suspension_days',
    'description',
    'corrective_action',
    'effective_on',
    'issued_by',
])]
class DisciplinaryRecord extends Model
{
    /** @use HasFactory<DisciplinaryRecordFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'incident_date' => 'date:Y-m-d',
            'effective_on' => 'date:Y-m-d',
            'offense' => DisciplinaryOffense::class,
            'offense_level' => OffenseLevel::class,
            'action' => DisciplinaryAction::class,
            'suspension_days' => 'integer',
            'acknowledged_at' => 'datetime',
            'replied_at' => 'datetime',
            'review_outcome' => ReplyOutcome::class,
            'reviewed_at' => 'datetime',
        ];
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
     * Still waiting on the employee: not yet acknowledged, or still owed the
     * written explanation it asks for. Acknowledging alone does not clear it.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(fn (Builder $waiting) => $waiting
            ->whereNull('acknowledged_at')
            ->orWhere(fn (Builder $unanswered) => $unanswered
                ->whereNull('replied_at')
                ->where('action', '!=', DisciplinaryAction::Termination->value)));
    }

    /**
     * Not yet closed: still waiting on the employee, or answered and still
     * waiting on HR's conclusion. A termination closes once acknowledged, as
     * it asks for no reply.
     *
     * @param  Builder<DisciplinaryRecord>  $query
     */
    public function scopeUnresolved(Builder $query): void
    {
        $query->where(fn (Builder $open) => $open
            ->whereNull('acknowledged_at')
            ->orWhere(fn (Builder $unconcluded) => $unconcluded
                ->whereNull('reviewed_at')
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
     * The decision in one line -- "Suspension (3 days)", or just the action.
     */
    public function actionLabel(): string
    {
        if ($this->action->isServedInDays() && $this->suspension_days !== null) {
            return "{$this->action->label()} ({$this->suspension_days} ".
                ($this->suspension_days === 1 ? 'day' : 'days').')';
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
