<?php

namespace App\Models;

use App\Enums\EvaluationRecommendation;
use App\Enums\EvaluationStatus;
use Database\Factories\PerformanceEvaluationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A half-year appraisal for one employee.
 *
 * The timestamps that move it between states -- self_assessed_at, released_at,
 * acknowledged_at -- are cast but deliberately not fillable. They are written
 * by the transitions below, never by mass assignment, so no request body can
 * declare an appraisal released.
 */
#[Fillable([
    'employee_id',
    'period',
    'status',
    'kpi_average',
    'kpi_weight',
    'kpi_breakdown',
    'kpi_percent',
    'competency_score',
    'self_competency_percent',
    'supervisor_competency_percent',
    'competency_percent',
    'competency_weight',
    'overall_score',
    'overall_percent',
    'recommendation',
    'overall_remarks',
    'development_notes',
    'training_needs',
    'self_remarks',
    'evaluated_by',
])]
class PerformanceEvaluation extends Model
{
    /** @use HasFactory<PerformanceEvaluationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Y-m-d, never a bare date cast: that JSON-encodes as UTC, and in
            // Asia/Manila (UTC+8) midnight on 1 July becomes 30 June -- which
            // would report the appraisal against the previous half.
            'period' => 'date:Y-m-d',
            'status' => EvaluationStatus::class,
            'recommendation' => EvaluationRecommendation::class,
            'kpi_average' => 'decimal:2',
            'kpi_weight' => 'decimal:2',
            'kpi_breakdown' => 'array',
            'competency_score' => 'decimal:2',
            'competency_weight' => 'decimal:2',
            'overall_score' => 'decimal:2',
            'kpi_percent' => 'decimal:2',
            'self_competency_percent' => 'decimal:2',
            'supervisor_competency_percent' => 'decimal:2',
            'competency_percent' => 'decimal:2',
            'overall_percent' => 'decimal:2',
            'self_assessed_at' => 'datetime',
            'released_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * The half-year, pinned to 1 January or 1 July.
     *
     * Accepts any date inside the half and stores the same thing either way.
     * The rest of the date is not part of the record, so it is never allowed
     * to vary -- otherwise the unique index on (employee_id, period) would let
     * one half be opened a hundred and eighty times.
     */
    protected function setPeriodAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['period'] = null;

            return;
        }

        $date = Carbon::parse($value);

        $this->attributes['period'] = $date
            ->setMonth($date->month <= 6 ? 1 : 7)
            ->startOfMonth()
            ->toDateString();
    }

    /**
     * Newest half first.
     *
     * @param  Builder<PerformanceEvaluation>  $query
     */
    public function scopeInAppraisalOrder(Builder $query): void
    {
        $query->orderByDesc('period')->orderByDesc('id');
    }

    public function isDraft(): bool
    {
        return $this->status === EvaluationStatus::Draft;
    }

    public function isSelfAssessed(): bool
    {
        return $this->self_assessed_at !== null;
    }

    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }

    /**
     * Whether every competency carries HR's rating.
     *
     * The gate on release: an average taken over a half-filled set is a wrong
     * number rather than a partial one.
     */
    public function isFullyRated(): bool
    {
        $competencies = $this->evaluationCompetencies;

        return $competencies->isNotEmpty()
            && $competencies->every(fn (EvaluationCompetency $row): bool => $row->rating !== null);
    }

    /**
     * The overall result as a percentage.
     *
     * Appraisals released before the percentage form carry only the 1-5
     * score, which reads the same way the form reads a rating: out of five.
     */
    public function overallPercent(): ?float
    {
        if ($this->overall_percent !== null) {
            return (float) $this->overall_percent;
        }

        return $this->overall_score === null ? null : round((float) $this->overall_score / 5 * 100, 2);
    }

    /**
     * Whether this half is the second one.
     */
    public function isSecondHalf(): bool
    {
        return $this->period->month >= 7;
    }

    /**
     * The half as it reads on screen, e.g. "January to June 2026".
     */
    public function periodLabel(): string
    {
        return $this->isSecondHalf()
            ? 'July to December '.$this->period->year
            : 'January to June '.$this->period->year;
    }

    /**
     * The machine form used on the queue's query string, e.g. "2026-1".
     */
    public function periodKey(): string
    {
        return $this->period->year.'-'.($this->isSecondHalf() ? 2 : 1);
    }

    /**
     * Records the employee's self-assessment as submitted.
     *
     * The first submission is the one that counts, so a second visit does not
     * move the date -- and the per-competency fields are read-only from then on.
     */
    public function markSelfAssessed(): void
    {
        if ($this->isSelfAssessed()) {
            return;
        }

        $this->forceFill(['self_assessed_at' => now()])->save();
    }

    /**
     * Records the employee's confirmation that they have read the appraisal.
     */
    public function acknowledge(): void
    {
        if ($this->isAcknowledged()) {
            return;
        }

        $this->forceFill([
            'acknowledged_at' => now(),
            'status' => EvaluationStatus::Acknowledged,
        ])->save();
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
    public function evaluatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /**
     * @return HasMany<EvaluationCompetency, $this>
     */
    public function evaluationCompetencies(): HasMany
    {
        return $this->hasMany(EvaluationCompetency::class)->orderBy('id');
    }
}
