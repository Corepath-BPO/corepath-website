<?php

namespace App\Models;

use App\Enums\AttendanceRequestStatus;
use Database\Factories\AttendanceChangeRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'time_entry_id',
    'work_date',
    'requested_clock_in_at',
    'requested_meal_break_start_at',
    'requested_meal_break_end_at',
    'requested_clock_out_at',
    'previous_clock_in_at',
    'previous_meal_break_start_at',
    'previous_meal_break_end_at',
    'previous_clock_out_at',
    'previous_worked_minutes',
    'previous_captured_at',
    'reason',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class AttendanceChangeRequest extends Model
{
    /** @use HasFactory<AttendanceChangeRequestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
            'requested_clock_in_at' => 'datetime',
            'requested_meal_break_start_at' => 'datetime',
            'requested_meal_break_end_at' => 'datetime',
            'requested_clock_out_at' => 'datetime',
            'previous_clock_in_at' => 'datetime',
            'previous_meal_break_start_at' => 'datetime',
            'previous_meal_break_end_at' => 'datetime',
            'previous_clock_out_at' => 'datetime',
            'previous_worked_minutes' => 'integer',
            'previous_captured_at' => 'datetime',
            'status' => AttendanceRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<AttendanceChangeRequest>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', AttendanceRequestStatus::Pending);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The shift being corrected, when there is one to point at.
     *
     * @return BelongsTo<TimeEntry, $this>
     */
    public function timeEntry(): BelongsTo
    {
        return $this->belongsTo(TimeEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * The requested punches, in the order they were worked.
     *
     * @return array<int, Carbon|null>
     */
    public function requestedPunches(): array
    {
        return [
            $this->requested_clock_in_at,
            $this->requested_meal_break_start_at,
            $this->requested_meal_break_end_at,
            $this->requested_clock_out_at,
        ];
    }

    /**
     * The punches this correction replaced, in the order they were worked.
     *
     * Only meaningful once `previous_captured_at` is set: four nulls are a
     * shift that did not exist before approval, and a request decided before
     * the columns existed has nothing to say either way.
     *
     * @return array<int, Carbon|null>
     */
    public function previousPunches(): array
    {
        return [
            $this->previous_clock_in_at,
            $this->previous_meal_break_start_at,
            $this->previous_meal_break_end_at,
            $this->previous_clock_out_at,
        ];
    }

    /**
     * Whether what the shift said before this correction was kept.
     */
    public function keptPreviousPunches(): bool
    {
        return $this->previous_captured_at !== null;
    }
}
