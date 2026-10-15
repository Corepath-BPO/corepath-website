<?php

namespace App\Services\Calendar;

use App\Models\Booking;
use Carbon\CarbonInterface;

/**
 * Used until Outlook sync is switched on: nobody is busy outside CorePath, and
 * no event is written anywhere. The client still gets an .ics invite by email.
 */
class NullCalendar implements CalendarGateway
{
    public function busy(string $mailbox, CarbonInterface $from, CarbonInterface $to): array
    {
        return [];
    }

    public function createEvent(Booking $booking): array
    {
        return ['id' => null, 'join_url' => null];
    }

    public function moveEvent(Booking $booking): void {}

    public function cancelEvent(Booking $booking, ?string $reason = null): void {}
}
