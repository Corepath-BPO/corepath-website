<?php

namespace App\Enums;

/**
 * How much of the week a requested position covers, or that the client
 * would like advice on it during the consultation.
 */
enum EngagementType: string
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case NotSure = 'not_sure';

    public function label(): string
    {
        return match ($this) {
            self::FullTime => 'Full-time (40 hours/week)',
            self::PartTime => 'Part-time',
            self::NotSure => 'Not sure — need guidance',
        };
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
