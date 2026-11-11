<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The show we are exhibiting at, read from config/events.php and judged
 * against today.
 *
 * Everything that changes with the calendar -- the page's wording, whether a
 * booth meeting can still be offered, whether the banner shows at all -- asks
 * here, so the page and the banner cannot disagree about where the show is.
 */
class TradeShow
{
    public const string Upcoming = 'upcoming';

    public const string Live = 'live';

    public const string Past = 'past';

    /**
     * Whether the show may be seen on the public site at all.
     */
    public static function isPublished(): bool
    {
        return (bool) config('events.show.published');
    }

    /**
     * Where the show stands today: before it, on its days, or after it.
     */
    public static function phase(?CarbonInterface $today = null): string
    {
        $today = CarbonImmutable::parse($today ?? today())->startOfDay();

        return match (true) {
            $today->lessThan(self::date('starts_on')) => self::Upcoming,
            $today->lessThanOrEqualTo(self::date('ends_on')) => self::Live,
            default => self::Past,
        };
    }

    /**
     * The site-wide banner, or null outside the window it runs in.
     *
     * @return array{phase: string, label: string, short_name: string, booth: string|null, dates: string}|null
     */
    public static function banner(?CarbonInterface $today = null): ?array
    {
        if (! self::isPublished()) {
            return null;
        }

        $today = CarbonImmutable::parse($today ?? today())->startOfDay();

        if ($today->lessThan(self::date('banner_from')) || $today->greaterThan(self::date('follow_up_until'))) {
            return null;
        }

        return [
            'phase' => self::phase($today),
            'label' => config('events.show.banner_label') ?? config('events.show.short_name'),
            'short_name' => config('events.show.short_name'),
            'booth' => config('events.show.booth'),
            'dates' => self::dates(),
        ];
    }

    /**
     * How a visitor can ask to meet. A booth meeting is offered only until
     * the show closes.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function meetingOptions(?CarbonInterface $today = null): array
    {
        $shortName = config('events.show.short_name');

        return collect([
            ['value' => 'booth', 'label' => "Meet at the booth during {$shortName}"],
            ['value' => 'call', 'label' => 'A virtual consultation'],
        ])
            ->reject(fn (array $option): bool => $option['value'] === 'booth' && self::phase($today) === self::Past)
            ->values()
            ->all();
    }

    /**
     * The show's days as the page prints them: "February 2–4, 2027".
     */
    public static function dates(): string
    {
        $start = self::date('starts_on');
        $end = self::date('ends_on');

        if ($start->isSameMonth($end)) {
            return "{$start->format('F j')}–{$end->format('j, Y')}";
        }

        return "{$start->format('F j')} – {$end->format('F j, Y')}";
    }

    private static function date(string $key): CarbonImmutable
    {
        return CarbonImmutable::parse(config("events.show.{$key}"))->startOfDay();
    }
}
