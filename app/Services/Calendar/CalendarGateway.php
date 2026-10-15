<?php

namespace App\Services\Calendar;

use App\Models\Booking;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The hosts' real calendars, as far as booking needs them: when each one is
 * busy, and the event a booked call becomes.
 */
interface CalendarGateway
{
    /**
     * The stretches this mailbox is already taken, in UTC.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    public function busy(string $mailbox, CarbonInterface $from, CarbonInterface $to): array;

    /**
     * Put the call in the host's calendar and invite the client.
     *
     * @return array{id: ?string, join_url: ?string}
     */
    public function createEvent(Booking $booking): array;

    /**
     * Move an existing event to the booking's current time.
     */
    public function moveEvent(Booking $booking): void;

    /**
     * Cancel the event, which tells every attendee.
     */
    public function cancelEvent(Booking $booking, ?string $reason = null): void;
}
