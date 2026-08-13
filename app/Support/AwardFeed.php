<?php

namespace App\Support;

use App\Models\Award;
use App\Models\User;

/**
 * The newest award, for the header bell.
 *
 * Recognition that nobody sees is not recognition, and the honoree card lives
 * only on the staff dashboard. This puts the same award on every page for as
 * long as it is news.
 */
class AwardFeed
{
    /**
     * How long an award counts as news. Measured from when it was recorded
     * rather than the day it covers: a monthly award is dated the first of the
     * month, so an award written on the 25th would otherwise be stale on
     * arrival.
     */
    private const FRESH_DAYS = 30;

    /**
     * The latest award if it is still recent, otherwise nothing.
     *
     * Not filtered by is_published, for the same reason the dashboard is not:
     * that switch decides what visitors see, not what colleagues do.
     *
     * @return array{id: int, title: string, recipient: string, period: string, is_mine: bool, is_public: bool}|null
     */
    public static function latest(User $user): ?array
    {
        // The current honoree, not the most recently typed in: an award
        // backfilled for an old month is history, and history is not news.
        $award = Award::query()->inWallOrder()->first();

        if ($award === null || $award->created_at === null) {
            return null;
        }

        if ($award->created_at->lt(now()->subDays(self::FRESH_DAYS))) {
            return null;
        }

        return [
            'id' => $award->id,
            'title' => $award->title(),
            'recipient' => $award->recipient_name,
            'period' => $award->periodLabel(),
            // Lets the bell congratulate the recipient rather than tell them
            // about themselves in the third person.
            'is_mine' => $award->employee_id !== null
                && $award->employee_id === $user->employee?->id,
            // Only a published award has a public page to link to.
            'is_public' => $award->is_published,
        ];
    }
}
