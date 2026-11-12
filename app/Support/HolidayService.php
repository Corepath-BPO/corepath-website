<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class HolidayService
{
    /**
     * Holidays that fall within the given (inclusive) date range.
     *
     * @return list<array{date: string, name: string, country: string}>
     */
    public static function forRange(Carbon $start, Carbon $end): array
    {
        $holidays = [];

        /** @var list<string> $enabled */
        $enabled = config('holidays.enabled', []);

        foreach (range($start->year, $end->year) as $year) {
            foreach ($enabled as $country) {
                foreach (static::forCountryYear($country, $year) as $holiday) {
                    $date = Carbon::parse($holiday['date']);

                    if ($date->betweenIncluded($start, $end)) {
                        $holidays[] = $holiday;
                    }
                }
            }
        }

        usort($holidays, fn (array $a, array $b): int => $a['date'] <=> $b['date']);

        return $holidays;
    }

    /**
     * @return list<array{date: string, name: string, country: string}>
     */
    public static function forMonth(Carbon $month): array
    {
        return static::forRange($month->copy()->startOfMonth(), $month->copy()->endOfMonth());
    }

    /**
     * The next upcoming holidays from today.
     *
     * @return list<array{date: string, name: string, country: string}>
     */
    public static function upcoming(int $limit = 5): array
    {
        $today = Carbon::today();

        return array_slice(
            static::forRange($today, $today->copy()->addYear()),
            0,
            $limit,
        );
    }

    /**
     * @return list<array{date: string, name: string, country: string}>
     */
    private static function forCountryYear(string $country, int $year): array
    {
        /** @var array<string, mixed>|null $config */
        $config = config("holidays.countries.{$country}");

        if ($config === null) {
            return [];
        }

        $result = [];
        $add = function (string $date, string $name) use (&$result, $country): void {
            $result[] = ['date' => $date, 'name' => $name, 'country' => $country];
        };

        foreach (($config['fixed'] ?? []) as $md => $name) {
            [$month, $day] = explode('-', $md);
            $add(static::ymd($year, (int) $month, (int) $day), $name);
        }

        foreach (($config['floating'] ?? []) as $rule) {
            [$nth, $weekday, $month, $name] = $rule;
            $date = Carbon::parse(static::nthWeekday($year, (int) $month, (int) $weekday, $nth))
                ->addDays((int) ($rule[4] ?? 0));
            $add($date->toDateString(), $name);
        }

        if (! empty($config['easter'])) {
            $easter = Carbon::createFromTimestamp(easter_date($year));
            foreach ($config['easter'] as $offset => $name) {
                $add($easter->copy()->addDays((int) $offset)->toDateString(), $name);
            }
        }

        foreach (($config['movable'][(string) $year] ?? []) as $md => $name) {
            [$month, $day] = explode('-', $md);
            $add(static::ymd($year, (int) $month, (int) $day), $name);
        }

        return $result;
    }

    private static function ymd(int $year, int $month, int $day): string
    {
        return Carbon::create($year, $month, $day)->toDateString();
    }

    /**
     * Resolve the nth (1-4 or "last") weekday of a month to a date string.
     */
    private static function nthWeekday(int $year, int $month, int $weekday, int|string $nth): string
    {
        $date = Carbon::create($year, $month, 1);

        if ($nth === 'last') {
            $date = $date->copy()->endOfMonth();
            while ($date->dayOfWeek !== $weekday) {
                $date->subDay();
            }

            return $date->toDateString();
        }

        $target = (int) $nth;
        $count = 0;

        for ($i = 0; $i < 31; $i++) {
            if ($date->dayOfWeek === $weekday) {
                $count++;
                if ($count === $target) {
                    return $date->toDateString();
                }
            }
            $date->addDay();
        }

        return $date->toDateString();
    }
}
