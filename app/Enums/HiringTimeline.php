<?php

namespace App\Enums;

/**
 * How soon a prospective client wants their first employee to start.
 *
 * The strongest sales signal on the consultation form: it sorts a lead that
 * needs a call today from one still reading the website.
 */
enum HiringTimeline: string
{
    case Asap = 'asap';
    case Within30Days = 'within_30_days';
    case Within60To90Days = 'within_60_to_90_days';
    case MoreThan90Days = 'more_than_90_days';
    case StillExploring = 'still_exploring';

    public function label(): string
    {
        return match ($this) {
            self::Asap => 'As soon as possible',
            self::Within30Days => 'Within 30 days',
            self::Within60To90Days => 'Within 60–90 days',
            self::MoreThan90Days => 'More than 90 days',
            self::StillExploring => 'Still exploring',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $timeline): array => ['value' => $timeline->value, 'label' => $timeline->label()],
            self::cases(),
        );
    }
}
