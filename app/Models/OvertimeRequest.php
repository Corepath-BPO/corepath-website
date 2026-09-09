<?php

namespace App\Models;

use App\Enums\OvertimeStatus;
use Database\Factories\OvertimeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'work_date',
    'started_at',
    'ended_at',
    'hours',
    'reason',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'payroll_processed_at',
    'payroll_processed_by',
])]
class OvertimeRequest extends Model
{
    /** @use HasFactory<OvertimeRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'hours' => 'decimal:2',
            'status' => OvertimeStatus::class,
            'reviewed_at' => 'datetime',
            'payroll_processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function payrollProcessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payroll_processed_by');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeAwaitingDecision(Builder $query): void
    {
        $query->where('status', OvertimeStatus::Pending);
    }

    /**
     * Approved overtime that has not yet been handed to payroll.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeAwaitingPayroll(Builder $query): void
    {
        $query->where('status', OvertimeStatus::Approved)->whereNull('payroll_processed_at');
    }

    /**
     * Whether these hours have already been handed to payroll.
     */
    public function isPayrollProcessed(): bool
    {
        return $this->payroll_processed_at !== null;
    }

    /**
     * Whether the employee may still take this back.
     *
     * Once decided it stays on the record: the decision was communicated, and
     * a withdrawal afterwards would erase the answer along with the question.
     */
    public function canBeWithdrawn(): bool
    {
        return $this->status->isOpen();
    }
}
