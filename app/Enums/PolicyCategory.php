<?php

namespace App\Enums;

enum PolicyCategory: string
{
    case General = 'general';
    case Conduct = 'conduct';
    case Attendance = 'attendance';
    case LeaveAndBenefits = 'leave_and_benefits';
    case Compensation = 'compensation';
    case ItAndSecurity = 'it_and_security';
    case HealthAndSafety = 'health_and_safety';

    public function label(): string
    {
        return match ($this) {
            self::General => 'General',
            self::Conduct => 'Code of Conduct',
            self::Attendance => 'Attendance & Time',
            self::LeaveAndBenefits => 'Leave & Benefits',
            self::Compensation => 'Compensation',
            self::ItAndSecurity => 'IT & Security',
            self::HealthAndSafety => 'Health & Safety',
        };
    }

    /**
     * Every category as `{value, label}`, in the order the handbook lists them.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category): array => ['value' => $category->value, 'label' => $category->label()],
            self::cases(),
        );
    }
}
