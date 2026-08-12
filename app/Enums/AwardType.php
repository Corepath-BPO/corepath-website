<?php

namespace App\Enums;

enum AwardType: string
{
    case EmployeeOfTheMonth = 'employee_of_the_month';
    case StarOfTheMonth = 'star_of_the_month';
    case TeamOfTheMonth = 'team_of_the_month';
    case Excellence = 'excellence';
    case YearsOfService = 'years_of_service';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::EmployeeOfTheMonth => 'Employee of the Month',
            self::StarOfTheMonth => 'Star of the Month',
            self::TeamOfTheMonth => 'Team of the Month',
            self::Excellence => 'Excellence Award',
            self::YearsOfService => 'Years of Service',
            self::Other => 'Other',
        };
    }

    /**
     * Whether this award names a period rather than a date -- "July 2026"
     * reads better than "July 3, 2026" on a monthly award.
     */
    public function isMonthly(): bool
    {
        return in_array($this, [
            self::EmployeeOfTheMonth,
            self::StarOfTheMonth,
            self::TeamOfTheMonth,
        ], true);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }
}
