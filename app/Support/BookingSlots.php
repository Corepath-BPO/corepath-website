<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\BookingDateOverride;
use App\Models\BookingHost;
use App\Models\BookingSetting;
use App\Services\Calendar\CalendarGateway;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The times a client may book, and which hosts are free at each.
 *
 * A slot is open when at least one active host is free: inside their hours for
 * that date (a date override replaces the weekly hours), clear of every call
 * already booked with them plus the buffer either side, clear of anything in
 * their Outlook calendar, and inside the notice and look-ahead limits.
 *
 * Everything is worked in UTC and handed out as UTC instants. The browser
 * shows them in the visitor's zone; hours are written in the host's zone.
 */
class BookingSlots
{
    public function __construct(private CalendarGateway $calendar) {}

    /**
     * Open slots between two instants: start instant (UTC, ISO 8601) => the
     * user ids of the hosts free then.
     *
     * @param  bool  $fresh  Skip the short Outlook cache. Used when booking, so a
     *                       slot is checked against the calendar as it is now.
     * @return array<string, list<int>>
     */
    public function between(CarbonInterface $from, CarbonInterface $to, bool $fresh = false, ?int $ignoringBookingId = null): array
    {
        $settings = BookingSetting::current();

        if (! $settings->is_enabled) {
            return [];
        }

        $earliest = CarbonImmutable::now('UTC')->addHours($settings->min_notice_hours);
        $latest = CarbonImmutable::now('UTC')->addDays($settings->max_days_ahead)->endOfDay();
        $from = max(CarbonImmutable::instance($from)->utc(), $earliest);
        $to = min(CarbonImmutable::instance($to)->utc(), $latest);

        if ($from->greaterThanOrEqualTo($to)) {
            return [];
        }

        $slots = [];

        $hosts = BookingHost::query()->active()->with(['user:id,email', 'windows', 'dateOverrides'])->get();

        foreach ($hosts as $host) {
            if ($host->user === null) {
                continue;
            }

            $taken = $this->taken($host, $from, $to, $settings, $fresh, $ignoringBookingId);

            foreach ($this->windows($host, $from, $to) as [$windowStart, $windowEnd]) {
                $slot = $windowStart;

                while ($slot->addMinutes($settings->meeting_minutes)->lessThanOrEqualTo($windowEnd)) {
                    $slotEnd = $slot->addMinutes($settings->meeting_minutes);

                    if ($slot->greaterThanOrEqualTo($from) && $slot->lessThan($to) && ! $this->clashes($slot, $slotEnd, $taken)) {
                        $slots[$slot->format('Y-m-d\TH:i:s\Z')][] = $host->user_id;
                    }

                    $slot = $slotEnd;
                }
            }
        }

        ksort($slots);

        return $slots;
    }

    /**
     * The hosts free at exactly this start, checked against the calendar as it
     * is right now.
     *
     * @return list<int>
     */
    public function hostsFreeAt(CarbonInterface $start, ?int $ignoringBookingId = null): array
    {
        $start = CarbonImmutable::instance($start)->utc();
        $key = $start->format('Y-m-d\TH:i:s\Z');

        return $this->between($start, $start->addMinute(), fresh: true, ignoringBookingId: $ignoringBookingId)[$key] ?? [];
    }

    /**
     * Of the hosts free, the one to give the call to: whoever has the fewest
     * calls still ahead of them, so the work is shared rather than piled on
     * whoever happens to be first in the list.
     *
     * @param  list<int>  $hostUserIds
     */
    public function pickHost(array $hostUserIds, ?int $preferUserId = null): ?int
    {
        if ($hostUserIds === []) {
            return null;
        }

        if ($preferUserId !== null && in_array($preferUserId, $hostUserIds, true)) {
            return $preferUserId;
        }

        $load = Booking::query()
            ->confirmed()
            ->where('starts_at', '>=', now())
            ->whereIn('host_user_id', $hostUserIds)
            ->selectRaw('host_user_id, COUNT(*) as upcoming')
            ->groupBy('host_user_id')
            ->pluck('upcoming', 'host_user_id');

        return collect($hostUserIds)
            ->sortBy(fn (int $id): string => sprintf('%06d-%010d', (int) ($load[$id] ?? 0), $id))
            ->first();
    }

    /**
     * The host's working stretches overlapping the range, in UTC.
     *
     * Walked a day at a time in the host's own zone, so "9 to 5" means their
     * nine to five whatever zone the client is in -- and a date override,
     * written as a calendar date, lands on the day the host meant.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function windows(BookingHost $host, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $zone = $host->timezone ?: config('app.timezone');
        $day = $from->setTimezone($zone)->startOfDay()->subDay();
        $lastDay = $to->setTimezone($zone)->startOfDay()->addDay();

        $overrides = $host->dateOverrides->groupBy(fn (BookingDateOverride $override): string => $override->date->format('Y-m-d'));
        $weekly = $host->windows->groupBy('weekday');

        $windows = [];

        for (; $day->lessThanOrEqualTo($lastDay); $day = $day->addDay()) {
            $date = $day->format('Y-m-d');

            /** @var Collection<int, BookingDateOverride>|null $dayOverrides */
            $dayOverrides = $overrides->get($date);

            if ($dayOverrides !== null) {
                if ($dayOverrides->contains(fn (BookingDateOverride $override): bool => $override->isDayOff())) {
                    continue;
                }

                $stretches = $dayOverrides->map(fn (BookingDateOverride $override): array => [$override->starts_at, $override->ends_at]);
            } else {
                $stretches = ($weekly->get($day->dayOfWeek) ?? collect())->map(fn ($window): array => [$window->starts_at, $window->ends_at]);
            }

            foreach ($stretches as [$startsAt, $endsAt]) {
                $start = CarbonImmutable::parse("{$date} {$startsAt}", $zone)->utc();
                $end = CarbonImmutable::parse("{$date} {$endsAt}", $zone)->utc();

                if ($end->greaterThan($start)) {
                    $windows[] = [$start, $end];
                }
            }
        }

        return $windows;
    }

    /**
     * Everything already taken for this host around the range: their booked
     * calls widened by the buffer, and their Outlook busy time.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function taken(BookingHost $host, CarbonImmutable $from, CarbonImmutable $to, BookingSetting $settings, bool $fresh, ?int $ignoringBookingId): array
    {
        $buffer = $settings->buffer_minutes;
        $reach = $settings->meeting_minutes + $buffer;

        $booked = Booking::query()
            ->confirmed()
            ->where('host_user_id', $host->user_id)
            ->when($ignoringBookingId !== null, fn ($query) => $query->whereKeyNot($ignoringBookingId))
            ->where('starts_at', '<', $to->addMinutes($reach)->setTimezone(config('app.timezone')))
            ->where('ends_at', '>', $from->subMinutes($reach)->setTimezone(config('app.timezone')))
            ->get(['starts_at', 'ends_at'])
            ->map(fn (Booking $booking): array => [
                $booking->starts_at->toImmutable()->utc()->subMinutes($buffer),
                $booking->ends_at->toImmutable()->utc()->addMinutes($buffer),
            ])
            ->all();

        return [...$booked, ...$this->outlookBusy($host->user->email, $from->subDay(), $to->addDay(), $fresh)];
    }

    /**
     * The host's Outlook busy time. Cached for two minutes while visitors
     * browse, and read fresh at the moment of booking.
     *
     * A failure leaves the slot list to CorePath's own bookings rather than
     * taking the booking page down; the error is reported so it gets fixed.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function outlookBusy(string $mailbox, CarbonImmutable $from, CarbonImmutable $to, bool $fresh): array
    {
        $lookup = fn (): array => $this->calendar->busy($mailbox, $from, $to);

        try {
            if ($fresh) {
                return $lookup();
            }

            $key = 'booking.busy.'.md5($mailbox.$from->format('YmdH').$to->format('YmdH'));

            return Cache::remember($key, now()->addMinutes(2), $lookup);
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $taken
     */
    private function clashes(CarbonImmutable $start, CarbonImmutable $end, array $taken): bool
    {
        foreach ($taken as [$busyStart, $busyEnd]) {
            if ($start->lessThan($busyEnd) && $end->greaterThan($busyStart)) {
                return true;
            }
        }

        return false;
    }
}
