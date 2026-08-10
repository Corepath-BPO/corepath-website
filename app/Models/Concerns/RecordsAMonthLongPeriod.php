<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

/**
 * A date_from/date_to period recorded to the month rather than to the day.
 *
 * Several 201 File sections ask when something happened years ago -- a job, a
 * seminar, a stretch of volunteering. Nobody recalls the day, so asking for one
 * invites a guess that the 201 File then prints as though it were fact. These
 * sections stop at the month.
 *
 * The columns stay DATE with every value pinned to the first, so sorting and
 * range comparisons are untouched and the day simply carries no information.
 * The models pair this with `date:Y-m` casts, which is what keeps the day off
 * the screen; the mutators here are what keep it out of the database.
 */
trait RecordsAMonthLongPeriod
{
    protected function setDateFromAttribute(mixed $value): void
    {
        $this->attributes['date_from'] = self::firstOfTheMonth($value);
    }

    protected function setDateToAttribute(mixed $value): void
    {
        $this->attributes['date_to'] = self::firstOfTheMonth($value);
    }

    /**
     * The first of whatever month the value falls in.
     *
     * Accepts "2018-03" from the month input and a full date from a seeder or
     * an import, and stores the same thing either way. The day is not part of
     * the record, so it is never allowed to vary.
     */
    private static function firstOfTheMonth(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->startOfMonth()->toDateString();
    }
}
