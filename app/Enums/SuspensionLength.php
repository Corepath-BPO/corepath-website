<?php

namespace App\Enums;

/**
 * How long a suspension runs, in the brackets the company's policy sets by
 * gravity. The exact dates go on the record's effective date and summary.
 */
enum SuspensionLength: string
{
    case OneToThreeDays = '1_3_days';
    case FourToFiveDays = '4_5_days';
    case OneToThreeWeeks = '1_3_weeks';
    case OneMonth = '1_month';

    public function label(): string
    {
        return match ($this) {
            self::OneToThreeDays => '1–3 days',
            self::FourToFiveDays => '4–5 days',
            self::OneToThreeWeeks => '1–3 weeks',
            self::OneMonth => '1 month',
        };
    }
}
