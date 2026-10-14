<?php

namespace App\Enums;

/**
 * The generational cohort HR reads off its staff sheet.
 *
 * The HR dashboard deliberately charts age bands instead (see
 * HrAnalytics::ageBands()); this exists because HR asked for the staff list to
 * carry the same column as the sheet it replaces. The year bands are the
 * sheet's own.
 */
enum Generation: string
{
    case BabyBoomers = 'baby_boomers';
    case GenX = 'gen_x';
    case Millennials = 'millennials';
    case GenZ = 'gen_z';
    case GenAlpha = 'gen_alpha';

    /**
     * Null before 1946 -- no cohort the sheet names, and more likely a
     * mistyped year than a member of staff.
     */
    public static function fromBirthYear(int $year): ?self
    {
        return match (true) {
            $year < 1946 => null,
            $year <= 1964 => self::BabyBoomers,
            $year <= 1980 => self::GenX,
            $year <= 1996 => self::Millennials,
            $year <= 2012 => self::GenZ,
            default => self::GenAlpha,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::BabyBoomers => 'Baby Boomers',
            self::GenX => 'Gen. X',
            self::Millennials => 'Millennials',
            self::GenZ => 'Gen. Z',
            self::GenAlpha => 'Gen. Alpha',
        };
    }

    public function years(): string
    {
        return match ($this) {
            self::BabyBoomers => '1946–1964',
            self::GenX => '1965–1980',
            self::Millennials => '1981–1996',
            self::GenZ => '1997–2012',
            self::GenAlpha => '2013 onward',
        };
    }
}
