<?php

namespace App\Models;

use App\Enums\RestBreak;
use Carbon\CarbonInterface;
use Database\Factories\TimeEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'work_date',
    'clock_in_at',
    'clock_in_device_type',
    'clock_in_device',
    'clock_in_ip',
    'meal_break_start_at',
    'meal_break_end_at',
    'morning_break_start_at',
    'morning_break_end_at',
    'afternoon_break_start_at',
    'afternoon_break_end_at',
    'clock_out_at',
    'clock_out_device_type',
    'clock_out_device',
    'clock_out_ip',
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
            'work_date' => 'date:Y-m-d',
            'clock_in_at' => 'datetime',
            'meal_break_start_at' => 'datetime',
            'meal_break_end_at' => 'datetime',
            'morning_break_start_at' => 'datetime',
            'morning_break_end_at' => 'datetime',
            'afternoon_break_start_at' => 'datetime',
            'afternoon_break_end_at' => 'datetime',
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
     * The user's currently open shift — punched in, not yet punched out.
     *
     * A shift stays open until it is punched out, however long that takes: it
     * runs past midnight for a night shift, and past 24 hours for anything
     * longer. There is deliberately no age cutoff. One used to exist so that a
     * forgotten punch-out could not block the next day's punch-in, but it also
     * silently abandoned genuinely long shifts. A stuck shift is now visible
     * rather than discarded, and HR closes it from the attendance editor.
     */
    public static function openShiftFor(User $user): ?self
    {
        return static::query()
            ->where('user_id', $user->id)
            ->whereNotNull('clock_in_at')
            ->whereNull('clock_out_at')
            ->orderByDesc('clock_in_at')
            ->first();
    }

    /**
     * How long a meal break may run when no shift is assigned for the day.
     */
    public const DEFAULT_MEAL_BREAK_MINUTES = 60;

    /**
     * The minutes of meal break this shift allows.
     *
     * The assigned schedule's break when there is one, because that is what
     * over-break is measured against; the default otherwise.
     */
    public function mealBreakAllowanceMinutes(): int
    {
        $date = $this->work_date?->toDateString();
        $shift = $date === null ? null : $this->user?->employee?->shiftOn($date);

        return $shift?->break_minutes ?? self::DEFAULT_MEAL_BREAK_MINUTES;
    }

    /**
     * The most recent punch recorded on this shift, or null before punch-in.
     */
    public function lastPunchAt(): ?CarbonInterface
    {
        return collect([
            $this->clock_in_at,
            $this->meal_break_start_at,
            $this->meal_break_end_at,
            $this->morning_break_start_at,
            $this->morning_break_end_at,
            $this->afternoon_break_start_at,
            $this->afternoon_break_end_at,
            $this->clock_out_at,
        ])->filter()->max();
    }

    public function restBreakStart(RestBreak $restBreak): ?CarbonInterface
    {
        return $this->{$restBreak->startField().'_at'};
    }

    public function restBreakEnd(RestBreak $restBreak): ?CarbonInterface
    {
        return $this->{$restBreak->endField().'_at'};
    }

    /**
     * The rest break running right now, or null.
     */
    public function activeRestBreak(): ?RestBreak
    {
        return collect(RestBreak::cases())->first(
            fn (RestBreak $restBreak): bool => $this->restBreakStart($restBreak) !== null
                && $this->restBreakEnd($restBreak) === null,
        );
    }

    /**
     * When the afternoon break takes over from the morning one, or null before
     * the punch-in.
     *
     * Coming back from the meal break opens it, however early that was. The
     * hours are for a shift whose meal break is late or never taken.
     */
    public function restBreakSwitchAt(): ?CarbonInterface
    {
        $afterHours = $this->clock_in_at?->copy()->addHours(RestBreak::SWITCH_AFTER_HOURS);

        return $afterHours !== null && $this->meal_break_end_at?->lessThan($afterHours)
            ? $this->meal_break_end_at
            : $afterHours;
    }

    /**
     * Whether this break may be started now.
     *
     * Only the time clock asks. Corrections and admin edits record what
     * happened, whenever it did.
     */
    public function offersRestBreak(RestBreak $restBreak): bool
    {
        $switchAt = $this->restBreakSwitchAt();

        return $switchAt !== null && match ($restBreak) {
            RestBreak::Morning => now()->lessThan($switchAt),
            RestBreak::Afternoon => now()->greaterThanOrEqualTo($switchAt),
        };
    }

    /**
     * How many of the two rest breaks were taken.
     */
    public function restBreakCount(): int
    {
        return collect(RestBreak::cases())
            ->filter(fn (RestBreak $restBreak): bool => $this->restBreakStart($restBreak) !== null)
            ->count();
    }

    /**
     * Total finished rest-break time, in whole seconds.
     *
     * Paid, so it is reported beside worked time and never taken out of it.
     */
    public function restBreakSeconds(): int
    {
        return (int) collect(RestBreak::cases())
            ->sum(fn (RestBreak $restBreak): int => $this->secondsOfRestBreak($restBreak));
    }

    /**
     * Whole minutes the rest breaks ran past their allowance.
     *
     * Each is judged on its own: a short morning break does not buy a longer
     * afternoon one. Null while one is running -- it is not over yet.
     */
    public function overRestBreakMinutes(): ?int
    {
        if ($this->activeRestBreak() !== null) {
            return null;
        }

        return (int) collect(RestBreak::cases())->sum(fn (RestBreak $restBreak): int => max(
            0,
            intdiv($this->secondsOfRestBreak($restBreak), 60) - RestBreak::ALLOWED_MINUTES,
        ));
    }

    /**
     * "10:00 AM – 10:15 AM", or null when the break was not taken.
     */
    public function restBreakSpan(RestBreak $restBreak): ?string
    {
        return self::span($this->restBreakStart($restBreak), $this->restBreakEnd($restBreak));
    }

    /**
     * "12:00 PM – 1:00 PM", or null when no meal break was taken.
     */
    public function mealBreakSpan(): ?string
    {
        return self::span($this->meal_break_start_at, $this->meal_break_end_at);
    }

    private static function span(?CarbonInterface $start, ?CarbonInterface $end): ?string
    {
        return $start === null && $end === null
            ? null
            : ($start?->format('g:i A') ?? '…').' – '.($end?->format('g:i A') ?? '…');
    }

    /**
     * Both rest breaks as the time clock card offers them.
     *
     * The window goes with each so a card left open switches buttons on time.
     *
     * @return list<array{key: string, label: string, span: ?string, active: bool, opens_at: ?int, closes_at: ?int}>
     */
    public function restBreakOptions(): array
    {
        return array_map(fn (RestBreak $restBreak): array => [
            'key' => $restBreak->value,
            'label' => $restBreak->label(),
            'span' => $this->restBreakSpan($restBreak),
            'active' => $this->activeRestBreak() === $restBreak,
            'opens_at' => $restBreak === RestBreak::Afternoon ? $this->restBreakSwitchAt()?->getTimestampMs() : null,
            'closes_at' => $restBreak === RestBreak::Morning ? $this->restBreakSwitchAt()?->getTimestampMs() : null,
        ], RestBreak::cases());
    }

    private function secondsOfRestBreak(RestBreak $restBreak): int
    {
        $start = $this->restBreakStart($restBreak);
        $end = $this->restBreakEnd($restBreak);

        return $start === null || $end === null
            ? 0
            : max(0, $end->getTimestamp() - $start->getTimestamp());
    }

    /**
     * The date the shift finished, when that is later than the date it began.
     *
     * A shift is a span, not a day: punching in at 22:00 and out at 07:00 is
     * one shift covering two dates. Null when the shift is still open or
     * started and ended on the same date, so callers can show a second date
     * only when there actually is one.
     */
    public function endDate(): ?string
    {
        $end = $this->clock_out_at?->toDateString();

        return $end !== null && $end !== $this->work_date?->toDateString() ? $end : null;
    }

    /**
     * The punches as the admin attendance editor's date and time fields take them.
     *
     * @return array<string, ?string> a {punch}_date and a {punch}_time for every punch
     */
    public function editorValues(): array
    {
        return [
            'clock_in_date' => $this->clock_in_at?->toDateString(),
            'clock_in_time' => $this->clock_in_at?->format('H:i'),
            'meal_break_start_date' => $this->meal_break_start_at?->toDateString(),
            'meal_break_start_time' => $this->meal_break_start_at?->format('H:i'),
            'meal_break_end_date' => $this->meal_break_end_at?->toDateString(),
            'meal_break_end_time' => $this->meal_break_end_at?->format('H:i'),
            'clock_out_date' => $this->clock_out_at?->toDateString(),
            'clock_out_time' => $this->clock_out_at?->format('H:i'),
            ...collect(RestBreak::fields())->flatMap(fn (string $field): array => [
                "{$field}_date" => $this->{"{$field}_at"}?->toDateString(),
                "{$field}_time" => $this->{"{$field}_at"}?->format('H:i'),
            ])->all(),
        ];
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
            $this->activeRestBreak() !== null => 'on_break',
            $this->clock_in_at !== null => 'working',
            default => 'not_started',
        };
    }

    /**
     * Calculate worked minutes from clock in/out minus the meal break.
     *
     * Rest breaks are paid and stay in.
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
     * Worked time in whole seconds (shift span minus the meal break).
     *
     * Unlike calculateWorkedMinutes(), this keeps sub-minute precision so short
     * shifts don't round away to zero.
     */
    public function workedSeconds(): ?int
    {
        if ($this->clock_in_at === null || $this->clock_out_at === null) {
            return null;
        }

        $seconds = $this->clock_in_at->diffInSeconds($this->clock_out_at);

        if ($this->meal_break_start_at !== null && $this->meal_break_end_at !== null) {
            $seconds -= $this->meal_break_start_at->diffInSeconds($this->meal_break_end_at);
        }

        return (int) max(0, round($seconds));
    }

    /**
     * Total shift span (clock in to clock out), in whole seconds.
     */
    public function shiftSeconds(): ?int
    {
        if ($this->clock_in_at === null || $this->clock_out_at === null) {
            return null;
        }

        return (int) round($this->clock_in_at->diffInSeconds($this->clock_out_at));
    }

    /**
     * Total meal-break duration, in whole seconds.
     */
    public function breakSeconds(): int
    {
        if ($this->meal_break_start_at === null || $this->meal_break_end_at === null) {
            return 0;
        }

        return (int) round($this->meal_break_start_at->diffInSeconds($this->meal_break_end_at));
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

        if (($this->meal_break_start_at !== null && $this->meal_break_end_at === null) || $this->activeRestBreak() !== null) {
            $score -= 25;
        }

        return max(0, $score);
    }

    /**
     * The ordered punch events for the day.
     *
     * @return list<array{label: string, date: string, at: string}>
     */
    public function punches(): array
    {
        $events = [
            ['label' => 'Punch In', 'at' => $this->clock_in_at],
            ['label' => 'Meal Break', 'at' => $this->meal_break_start_at],
            ['label' => 'Punch In', 'at' => $this->meal_break_end_at],
            ...collect(RestBreak::cases())->flatMap(fn (RestBreak $restBreak): array => [
                ['label' => $restBreak->label(), 'at' => $this->restBreakStart($restBreak)],
                ['label' => $restBreak->label().' Ended', 'at' => $this->restBreakEnd($restBreak)],
            ])->all(),
            ['label' => 'Punch Out', 'at' => $this->clock_out_at],
        ];

        return collect($events)
            ->filter(fn (array $event): bool => $event['at'] !== null)
            // Rest breaks may fall either side of the meal break.
            ->sortBy(fn (array $event): int => $event['at']->getTimestamp())
            ->map(fn (array $event): array => [
                'label' => $event['label'],
                'date' => $event['at']->toDateString(),
                'at' => $event['at']->format('h:i:s A'),
            ])
            ->values()
            ->all();
    }
}
