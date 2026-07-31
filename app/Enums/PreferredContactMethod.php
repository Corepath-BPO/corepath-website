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
}
