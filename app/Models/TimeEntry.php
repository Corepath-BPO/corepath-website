<?php

namespace App\Models;

use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'work_date',
    'clock_in_at',
    'meal_break_start_at',
    'meal_break_end_at',
    'clock_out_at',
    'worked_minutes',
])]
class TimeEntry extends Model
{
    /** @use HasFactory<TimeEntryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'clock_in_at' => 'datetime',
            'meal_break_start_at' => 'datetime',
            'meal_break_end_at' => 'datetime',
            'clock_out_at' => 'datetime',
            'worked_minutes' => 'integer',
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
     * The current state of this shift.
     *
     * One of: not_started, working, on_break, completed.
     */
    public function status(): string
    {
        return match (true) {
            $this->clock_out_at !== null => 'completed',
            $this->meal_break_start_at !== null && $this->meal_break_end_at === null => 'on_break',
            $this->clock_in_at !== null => 'working',
            default => 'not_started',
        };
    }

    /**
     * Calculate worked minutes from clock in/out minus the meal break.
     */
    public function calculateWorkedMinutes(): int
    {
        if ($this->clock_in_at === null || $this->clock_out_at === null) {
            return 0;
        }

        $minutes = $this->clock_in_at->diffInMinutes($this->clock_out_at);

        if ($this->meal_break_start_at !== null && $this->meal_break_end_at !== null) {
            $minutes -= $this->meal_break_start_at->diffInMinutes($this->meal_break_end_at);
        }

        return (int) max(0, round($minutes));
    }

    /**
     * Total shift span (clock in to clock out), in minutes.
     */
    public function shiftMinutes(): ?int
    {
        if ($this->clock_in_at === null || $this->clock_out_at === null) {
            return null;
        }

        return (int) round($this->clock_in_at->diffInMinutes($this->clock_out_at));
    }

    /**
     * Total meal-break duration, in minutes.
     */
    public function breakMinutes(): int
    {
        if ($this->meal_break_start_at === null || $this->meal_break_end_at === null) {
            return 0;
        }

        return (int) round($this->meal_break_start_at->diffInMinutes($this->meal_break_end_at));
    }

    /**
     * A data-completeness score for the shift's punches (0–100).
     *
     * A clean shift has a clock in, a clock out, and any started break closed.
     */
    public function punchIntegrity(): int
    {
        if ($this->clock_in_at === null) {
            return 0;
        }

        $score = 100;

        if ($this->clock_out_at === null) {
            $score -= 50;
        }

        if ($this->meal_break_start_at !== null && $this->meal_break_end_at === null) {
            $score -= 25;
        }

        return max(0, $score);
    }

    /**
     * The ordered punch events for the day.
     *
     * @return list<array{label: string, at: string}>
     */
    public function punches(): array
    {
        $events = [
            ['label' => 'Punch In', 'at' => $this->clock_in_at],
            ['label' => 'Meal Break', 'at' => $this->meal_break_start_at],
            ['label' => 'Punch In', 'at' => $this->meal_break_end_at],
            ['label' => 'Punch Out', 'at' => $this->clock_out_at],
        ];

        return collect($events)
            ->filter(fn (array $event): bool => $event['at'] !== null)
            ->map(fn (array $event): array => [
                'label' => $event['label'],
                'at' => $event['at']->format('h:i A'),
            ])
            ->values()
            ->all();
    }
}
