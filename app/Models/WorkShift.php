<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\WorkShiftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A schedule: when a shift is meant to start, when it is meant to end, and
 * how long the break inside it is.
 *
 * Named WorkShift rather than Shift because TimeEntry already calls one
 * punched work period a shift. This is the schedule that one is judged
 * against, not the period itself.
 */
#[Fillable([
    'name',
    'starts_at',
    'ends_at',
    'break_minutes',
    'is_active',
])]
class WorkShift extends Model
{
    /** @use HasFactory<WorkShiftFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Strings, not datetimes: these are wall-clock times with no date
            // of their own, and casting them to a datetime pins them to
            // today, which then drifts across a DST boundary.
            'starts_at' => 'string',
            'ends_at' => 'string',
            'break_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<WorkShiftAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(WorkShiftAssignment::class);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Whether the shift finishes on the morning after it starts.
     *
     * Equal times count as overnight: a 21:00 to 21:00 shift is a full day,
     * not a zero-length one.
     */
    public function isOvernight(): bool
    {
        return $this->ends_at <= $this->starts_at;
    }

    /**
     * When this shift was meant to start on the given work date.
     */
    public function startOn(string $workDate): CarbonInterface
    {
        return Carbon::parse($workDate.' '.$this->starts_at);
    }

    /**
     * When this shift was meant to end, rolled onto the next day when the
     * shift runs past midnight.
     */
    public function endOn(string $workDate): CarbonInterface
    {
        $end = Carbon::parse($workDate.' '.$this->ends_at);

        return $this->isOvernight() ? $end->addDay() : $end;
    }

    /**
     * The scheduled span in minutes, break included.
     */
    public function spanMinutes(string $workDate = '2000-01-01'): int
    {
        return (int) $this->startOn($workDate)->diffInMinutes($this->endOn($workDate));
    }

    /**
     * "9:00 PM – 6:00 AM", as the schedule is spoken about.
     */
    public function window(): string
    {
        $format = fn (string $time): string => Carbon::parse('2000-01-01 '.$time)->format('g:i A');

        return $format($this->starts_at).' – '.$format($this->ends_at);
    }
}
