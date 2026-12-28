<?php

namespace App\Enums;

/**
 * The two paid rest breaks a shift allows beside its meal break.
 *
 * Both are optional and both stay inside worked hours, unlike the meal break,
 * which is docked. The morning break is offered until the meal break is over and
 * the afternoon break from then on. A shift without a meal break yet switches a
 * few hours after the punch-in, never by the time of day: a night shift has no
 * morning. One not taken in its window is forgone.
 */
enum RestBreak: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';

    public const ALLOWED_MINUTES = 15;

    /**
     * Hours after the punch-in at which the afternoon break replaces the
     * morning one, when no meal break has ended before then.
     */
    public const SWITCH_AFTER_HOURS = 4;

    public function label(): string
    {
        return match ($this) {
            self::Morning => 'Morning Break',
            self::Afternoon => 'Afternoon Break',
        };
    }

    /**
     * The form field its start is posted under. The column adds "_at".
     */
    public function startField(): string
    {
        return $this->value.'_break_start';
    }

    /**
     * The form field its end is posted under. The column adds "_at".
     */
    public function endField(): string
    {
        return $this->value.'_break_end';
    }

    /**
     * Every start and end field, in order.
     *
     * @return list<string>
     */
    public static function fields(): array
    {
        return collect(self::cases())
            ->flatMap(fn (self $restBreak): array => [$restBreak->startField(), $restBreak->endField()])
            ->all();
    }
}
