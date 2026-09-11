<?php

namespace App\Models;

use App\Enums\LeaveDayPortion;
use App\Enums\LeavePayStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use Database\Factories\LeaveRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'leave_type',
    'leave_type_other',
    'start_date',
    'end_date',
    'day_portion',
    'days',
    'charged_days',
    'reason',
    'work_covered_by',
    'status',
    'pay_status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'leave_balance_before',
    'leave_balance_after',
])]
class LeaveRequest extends Model
{
    /** @use HasFactory<LeaveRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'leave_type' => LeaveType::class,
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'day_portion' => LeaveDayPortion::class,
            // Float rather than decimal:2, which casts to a string: these are
            // arithmetic everywhere they are read -- summed into analytics,
            // subtracted from a balance, posted to the ledger. Two-decimal
            // presentation is formattedDays() and formatDays() in the UI.
            'days' => 'float',
            'charged_days' => 'float',
            'status' => LeaveStatus::class,
            'pay_status' => LeavePayStatus::class,
            'reviewed_at' => 'datetime',
            'leave_balance_before' => 'decimal:2',
            'leave_balance_after' => 'decimal:2',
        ];
    }

    /**
     * The days this leave draws from the balance when approved with pay.
     *
     * HR may charge fewer days than were filed -- a holiday inside the range,
     * a day the employee worked anyway. Until they do, the filed days stand.
     */
    public function chargeableDays(): float
    {
        return $this->charged_days ?? $this->days;
    }

    /**
     * The duration as it should be printed.
     *
     * Whole days must not read "3.00", and a half day must not read "1": the
     * figure is only ever a whole number or a half, so print the decimals
     * only when there are any.
     */
    public function formattedDays(): string
    {
        $days = $this->days;

        return fmod($days, 1.0) === 0.0 ? (string) (int) $days : number_format($days, 2);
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
}
