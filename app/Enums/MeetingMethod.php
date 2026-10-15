<?php

namespace App\Enums;

/**
 * How a booked consultation happens.
 */
enum MeetingMethod: string
{
    case Teams = 'teams';
    case Phone = 'phone';

    public function label(): string
    {
        return match ($this) {
            self::Teams => 'Microsoft Teams video call',
            self::Phone => 'Phone call',
        };
    }

    /**
     * @return list<array{value: string, label: string, hint: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $method): array => [
                'value' => $method->value,
                'label' => $method->label(),
                'hint' => match ($method) {
                    self::Teams => 'We send you a meeting link.',
                    self::Phone => 'We call you at the number you give us.',
                },
            ],
            self::cases(),
        );
    }
}
