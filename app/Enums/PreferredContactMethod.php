<?php

namespace App\Enums;

enum PreferredContactMethod: string
{
    case Email = 'email';
    case PhoneCall = 'phone_call';
    case Sms = 'sms';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::PhoneCall => 'Phone Call',
            self::Sms => 'SMS',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $method): array => ['value' => $method->value, 'label' => $method->label()],
            self::cases(),
        );
    }
}
