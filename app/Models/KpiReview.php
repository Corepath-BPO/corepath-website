<?php

namespace App\Models;

use App\Enums\KpiReviewStatus;
use Database\Factories\KpiReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A month's KPI review for one employee.
 *
 * The timestamps that move it between states -- self_assessed_at, released_at,
 * acknowledged_at -- are cast but deliberately not fillable. They are written
 * by the transitions below, never by mass assignment, so no request body can
 * declare a review released.
 */
#[Fillable([
    'employee_id',
    'period',
    'status',
    'overall_score',
    'overall_remarks',
    'self_remarks',
    'external_score',
    'external_report_path',
    'external_report_name',
    'scored_by',
])]
class KpiReview extends Model
{
    /** @use HasFactory<KpiReviewFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Serialised as Y-m rather than as a plain date: a plain date cast
            // goes out as UTC, and 1 August in a +08:00 app is 31 July there,
            // which would label the review the month before the one it covers.
            'period' => 'date:Y-m',
            'status' => KpiReviewStatus::class,
            // String, not float: a result that rounds is a result that argues.
            'overall_score' => 'decimal:2',
            // Whatever scale the external app uses, so no unit is assumed.
            'external_score' => 'decimal:2',
            'self_assessed_at' => 'datetime',
            'released_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * The month, pinned to the first.
     *
     * Accepts "2026-08" from the month input and a full date from a seeder,
     * and stores the same thing either way. The day is not part of the record,
     * so it is never allowed to vary -- otherwise the unique index on
     * (employee_id, period) would let one month be opened thirty-one times.
     */
    protected function setPeriodAttribute(mixed $value): void
    {
        $this->attributes['period'] = $value === null || $value === ''
            ? null
            : Carbon::parse($value)->startOfMonth()->toDateString();
    }

    /**
     * Newest month first.
     *
     * @param  Builder<KpiReview>  $query
     */
    public function scopeInReviewOrder(Builder $query): void
    {
        $query->orderByDesc('period')->orderByDesc('id');
    }

    public function isDraft(): bool
    {
        return $this->status === KpiReviewStatus::Draft;
    }

    public function isSelfAssessed(): bool
    {
        return $this->self_assessed_at !== null;
    }

    /**
     * Whether the employee submitted an external app's report for the month
     * rather than rating each KPI.
     */
    public function hasExternalReport(): bool
    {
        return $this->external_report_path !== null;
    }

    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    /**
     * Whether every KPI carries HR's rating.
     *
     * The gate on release: an average taken over a half-filled scorecard is a
     * wrong number rather than a partial one.
     */
    public function isFullyScored(): bool
    {
        $scores = $this->scores;

        return $scores->isNotEmpty()
            && $scores->every(fn (KpiScore $score): bool => $score->rating !== null);
    }

    /**
     * Records the employee's self-assessment as submitted.
     *
     * The first submission is the one that counts, so a second visit does not
     * move the date -- and the per-KPI fields are read-only from then on.
     */
    public function markSelfAssessed(): void
    {
        if ($this->isSelfAssessed()) {
            return;
        }

        $this->forceFill(['self_assessed_at' => now()])->save();
    }

    /**
     * Records the employee's confirmation that they have read the review.
     *
     * The first one is the one that counts, so a second visit does not move
     * the date.
     */
    public function acknowledge(): void
    {
        if ($this->isAcknowledged()) {
            return;
        }

        $this->forceFill([
            'acknowledged_at' => now(),
            'status' => KpiReviewStatus::Acknowledged,
        ])->save();
    }

    /**
     * The month as it reads on screen, e.g. "August 2026".
     */
    public function periodLabel(): string
    {
        return $this->period->format('F Y');
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function scoredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scored_by');
    }

    /**
     * @return HasMany<KpiScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(KpiScore::class)->orderBy('id');
    }
}
