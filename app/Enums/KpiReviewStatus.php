<?php

namespace App\Enums;

/**
 * Where a month's review has got to.
 *
 * Ordered as it is actually worked through, so a list rendered in declaration
 * order reads from unfinished to finished.
 */
enum KpiReviewStatus: string
{
    case Draft = 'draft';
    case Released = 'released';
    case Acknowledged = 'acknowledged';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Released => 'Released',
            self::Acknowledged => 'Acknowledged',
        };
    }

    /**
     * How heavily to mark it on screen.
     *
     * A semantic token rather than a CSS class: the colour is the Vue file's
     * decision, and the same token is read by two different screens.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::Released => 'pending',
            self::Acknowledged => 'done',
        };
    }

    /**
     * Whether HR may still change the ratings.
     *
     * A released score is what the employee was told. Editing it afterwards
     * would rewrite something somebody has already read and possibly signed.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Whether the employee may see HR's half of the review.
     *
     * A draft is visible to them -- that is where they self-assess -- but only
     * their own fields. Everything HR has written is withheld until release.
     */
    public function revealsScores(): bool
    {
        return $this !== self::Draft;
    }
}
