<?php

namespace App\Http\Requests;

use App\Enums\RestBreak;
use App\Models\AttendanceChangeRequest;
use App\Models\TimeEntry;
use App\Support\PunchSequence;
use App\Support\RestBreakPunches;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceChangeRequestRequest extends FormRequest
{
    /**
     * The requester's shifts on the day being corrected, resolved once.
     *
     * @var Collection<int, TimeEntry>|null
     */
    private ?Collection $shiftsOnWorkDate = null;

    /**
     * Whether the form itself named the shift, rather than it being bound
     * from the date in prepareForValidation().
     */
    private bool $shiftWasNamed = false;

    /**
     * Bind a day-level request to the shift it can only be about.
     *
     * The correction form names the shift when it is opened from one, and
     * carries a date alone when it is opened from the page header. An unnamed
     * request against a day that already holds exactly one shift is a
     * correction to that shift and has to be resolved to it here, because
     * approving an unbound request creates a shift: left unbound, the
     * corrected times are filed as a second shift standing beside the wrong
     * ones they were meant to replace, and the day is counted twice.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('time_entry_id')) {
            $this->shiftWasNamed = true;

            return;
        }

        $shifts = $this->shiftsOnWorkDate();

        if ($shifts->count() === 1) {
            $this->merge(['time_entry_id' => $shifts->first()->id]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Scoped to the requester: a shift id belonging to somebody else
            // must not resolve, or the reason field becomes a way to rewrite a
            // colleague's timesheet.
            'time_entry_id' => [
                'nullable',
                'integer',
                Rule::exists('time_entries', 'id')->where('user_id', $this->user()?->id),
            ],
            // A correction is always about a day already worked. Tomorrow's
            // shift has nothing to correct yet.
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'clock_in' => ['nullable', 'date_format:H:i'],
            'meal_break_start' => ['nullable', 'date_format:H:i'],
            'meal_break_end' => ['nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'clock_in_date' => ['nullable', 'date_format:Y-m-d'],
            'meal_break_start_date' => ['nullable', 'date_format:Y-m-d'],
            'meal_break_end_date' => ['nullable', 'date_format:Y-m-d'],
            'clock_out_date' => ['nullable', 'date_format:Y-m-d'],
            ...collect(RestBreak::fields())->flatMap(fn (string $punch): array => [
                $punch => ['nullable', 'date_format:H:i'],
                "{$punch}_date" => ['nullable', 'date_format:Y-m-d'],
            ])->all(),
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * Checks that have to run whether or not the field they report on was
     * submitted at all.
     *
     * Neither belongs in rules(): a rule on a nullable attribute is skipped
     * when the attribute is absent, and "no times were given" and "no shift
     * was named" are precisely the absent cases.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            $this->atLeastOnePunch(...),
            $this->datesStayWithinTheShift(...),
            $this->restBreaksFitTheShift(...),
            $this->theShiftIsNamedWhenTheDayHasSeveral(...),
            $this->noOpenRequestForTheSameShift(...),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.min' => 'Please explain what happened in a little more detail.',
            'work_date.before_or_equal' => 'You can only ask for a correction to a day already worked.',
        ];
    }

    /**
     * A request with no times on it asks for nothing.
     *
     * Reported against clock_in because it is the first field on the form, so
     * the message lands where someone is already looking.
     */
    private function atLeastOnePunch(Validator $validator): void
    {
        $punches = array_filter(
            [
                $this->input('clock_in'),
                $this->input('meal_break_start'),
                $this->input('meal_break_end'),
                $this->input('clock_out'),
                ...array_map(fn (string $punch): mixed => $this->input($punch), RestBreak::fields()),
            ],
            fn (mixed $time): bool => $time !== null && $time !== '',
        );

        if ($punches === []) {
            $validator->errors()->add('clock_in', 'Give at least one corrected time.');
        }
    }

    /**
     * The day the shift is to begin on, which the requested punches are built
     * forward from. Null when nothing parses.
     *
     * A shift the form named is opened with its own date filled in, so a
     * different date posted with it is deliberate: the employee is asking
     * for the shift to be moved, and the date is taken as given. A shift
     * bound from the date alone keeps its own work date -- that date may be
     * the morning it ended (see shiftsOnWorkDate()), and building the punches
     * from it would put every one a day late.
     */
    public function anchorDate(): ?CarbonInterface
    {
        $entry = ! $this->shiftWasNamed && $this->filled('time_entry_id')
            ? TimeEntry::query()->where('user_id', $this->user()?->id)->find($this->input('time_entry_id'))
            : null;

        if ($entry !== null) {
            return $entry->work_date->copy()->startOfDay();
        }

        return $this->filled('work_date')
            ? rescue(fn (): CarbonInterface => Carbon::parse($this->input('work_date'))->startOfDay(), null, false)
            : null;
    }

    /**
     * Staff may date a punch, but only within the shift it belongs to.
     *
     * The punch-in is on the date worked -- to move a shift, the employee
     * changes that date, which the admin then rules on. The rest may fall
     * that day or the next morning, as a night shift's do. Dated
     * punches are not rolled into order, so out-of-order ones are refused.
     */
    private function datesStayWithinTheShift(Validator $validator): void
    {
        $anchor = $this->anchorDate();

        if ($anchor === null || $validator->errors()->isNotEmpty()) {
            return;
        }

        $nextDay = $anchor->copy()->addDay()->toDateString();
        $previous = null;

        foreach (['clock_in', 'meal_break_start', 'meal_break_end', 'clock_out'] as $punch) {
            $time = $this->input($punch);
            $date = $this->input("{$punch}_date");

            if (blank($time) || blank($date)) {
                continue;
            }

            $allowed = $punch === 'clock_in' ? [$anchor->toDateString()] : [$anchor->toDateString(), $nextDay];

            if (! in_array($date, $allowed, true)) {
                $validator->errors()->add("{$punch}_date", $punch === 'clock_in'
                    ? 'Time in has to be on the date worked.'
                    : 'This has to be on the date worked or the morning after.');

                return;
            }

            $at = Carbon::parse("{$date} {$time}");

            if ($previous !== null && $at->lessThan($previous)) {
                $validator->errors()->add("{$punch}_date", 'This is earlier than the time before it.');

                return;
            }

            $previous = $at;
        }
    }

    /**
     * Rest breaks are not in the ordered list above, since either may be taken
     * before or after the meal break. They have to sit inside the shift and
     * clear of each other instead.
     */
    private function restBreaksFitTheShift(Validator $validator): void
    {
        if ($this->anchorDate() === null || $validator->errors()->isNotEmpty()) {
            return;
        }

        $latest = $this->anchorDate()->copy()->addDays(2);

        foreach ($this->restBreakPunches() as $punch => $at) {
            if ($at !== null && ($at->lessThan($this->anchorDate()) || $at->greaterThanOrEqualTo($latest))) {
                $validator->errors()->add("{$punch}_date", 'This has to be on the date worked or the morning after.');

                return;
            }
        }

        foreach (RestBreakPunches::problems($this->shiftPunches(), $this->restBreakPunches()) as $punch => $message) {
            $validator->errors()->add($punch, $message);
        }
    }

    /**
     * The shift's own punches as timestamps, in the order they were worked.
     *
     * @return array{clock_in: ?CarbonInterface, meal_break_start: ?CarbonInterface, meal_break_end: ?CarbonInterface, clock_out: ?CarbonInterface}
     */
    public function shiftPunches(): array
    {
        $punches = ['clock_in', 'meal_break_start', 'meal_break_end', 'clock_out'];

        return array_combine($punches, PunchSequence::build(
            $this->anchorDate(),
            array_map(fn (string $punch): ?string => $this->input($punch), $punches),
            array_map(fn (string $punch): ?string => $this->input("{$punch}_date"), $punches),
        ));
    }

    /**
     * @return array<string, CarbonInterface|null>
     */
    public function restBreakPunches(): array
    {
        return RestBreakPunches::build($this->anchorDate(), $this->shiftPunches()['clock_in'], $this->all());
    }

    /**
     * A day holding more than one shift has to say which one.
     *
     * Only the employee knows whether the times describe the shift they
     * worked in the morning or the call-in that followed it, and a guess
     * would rewrite one of the two. Days with one shift or none never reach
     * here -- the first is bound in prepareForValidation(), the second is the
     * missed punch-in that approving is meant to create.
     */
    private function theShiftIsNamedWhenTheDayHasSeveral(Validator $validator): void
    {
        if ($this->filled('time_entry_id') || $this->shiftsOnWorkDate()->count() < 2) {
            return;
        }

        $validator->errors()->add(
            'time_entry_id',
            'That day already has more than one shift on it. Open the shift you want corrected and ask from there.',
        );
    }

    /**
     * @return Collection<int, TimeEntry>
     */
    private function shiftsOnWorkDate(): Collection
    {
        if ($this->shiftsOnWorkDate !== null) {
            return $this->shiftsOnWorkDate;
        }

        // Runs before validation, so the date is whatever was posted: an
        // unparseable one resolves to no shifts and the date rule reports it.
        $workDate = $this->filled('work_date')
            ? rescue(fn (): Carbon => Carbon::parse($this->input('work_date')), null, false)
            : null;

        if ($this->user() === null || $workDate === null) {
            return $this->shiftsOnWorkDate = collect();
        }

        $started = TimeEntry::query()
            ->where('user_id', $this->user()->id)
            ->whereDate('work_date', $workDate)
            ->orderBy('clock_in_at')
            ->get();

        if ($started->isNotEmpty() || $this->punchesBeginOn($workDate)) {
            return $this->shiftsOnWorkDate = $started;
        }

        // A shift belongs to the date it began, so a night shift punched out
        // at six in the morning leaves that morning's date holding nothing --
        // and that date is exactly what someone correcting the shift they
        // just finished will pick. Fall back to the shift that ended on it.
        // Only as a fallback: on a night roster every date is the morning
        // after something, and a shift already begun that evening is the one
        // meant by "today".
        return $this->shiftsOnWorkDate = TimeEntry::query()
            ->where('user_id', $this->user()->id)
            ->whereDate('clock_out_at', $workDate)
            ->orderBy('clock_in_at')
            ->get();
    }

    /**
     * Whether the dated punches describe a shift that began on this date: a
     * punch-in on it, or any punch the day after.
     *
     * Neither can belong to a shift that ended on the date, so the request is
     * about a night never punched and not about the one before it.
     */
    private function punchesBeginOn(CarbonInterface $workDate): bool
    {
        $date = $workDate->toDateString();

        if ($this->filled('clock_in') && $this->input('clock_in_date') === $date) {
            return true;
        }

        return collect(['clock_in', 'meal_break_start', 'meal_break_end', 'clock_out', ...RestBreak::fields()])
            ->contains(fn (string $punch): bool => $this->filled($punch) && $this->input("{$punch}_date") > $date);
    }

    /**
     * One open request per shift.
     *
     * A second ask on the same shift cannot be acted on independently -- the
     * first approval rewrites the punches the second was written against --
     * and it doubles the queue for one problem.
     */
    private function noOpenRequestForTheSameShift(Validator $validator): void
    {
        $entryId = $this->input('time_entry_id');
        $workDate = $this->input('work_date');

        if ($entryId === null && $workDate === null) {
            return;
        }

        $exists = AttendanceChangeRequest::query()
            ->pending()
            ->where('user_id', $this->user()?->id)
            ->when(
                $entryId === null || $entryId === '',
                // A day with no shift on it is identified by its date alone.
                fn ($query) => $query->whereNull('time_entry_id')->whereDate('work_date', $workDate),
                fn ($query) => $query->where('time_entry_id', $entryId),
            )
            ->exists();

        if ($exists) {
            $validator->errors()->add(
                'time_entry_id',
                'You already have a correction request pending for this shift.',
            );
        }
    }
}
