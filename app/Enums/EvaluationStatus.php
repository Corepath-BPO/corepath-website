<?php

namespace App\Enums;

/**
 * Where a half-year appraisal has got to.
 *
 * Ordered as it is actually worked through, so a list rendered in declaration
 * order reads from unfinished to finished.
 *
 * Deliberately not KpiReviewStatus, which has the same three cases: an enum
 * named for monthly KPI reviews driving semi-annual appraisals reads wrong,
 * and the two lifecycles are free to diverge.
 */
enum EvaluationStatus: string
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
     * A semantic token rather than a CSS class: the colour is the Vue file's
     * decision, and the same token is read by more than one screen.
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
     * A released appraisal is what the employee was told. Editing it
     * afterwards rewrites something somebody has already read.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Whether the employee may see HR's half of the appraisal.
     *
     * A draft is visible to them -- that is where they self-assess -- but only
     * their own fields. HR's ratings, the scores and the recommendation are
     * withheld until release.
     */
    public function revealsScores(): bool
    {
        return $this !== self::Draft;
    }
}
