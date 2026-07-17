<?php

namespace App\Enums;

enum AssetType: string
{
    case Laptop = 'laptop';
    case Monitor = 'monitor';
    case Keyboard = 'keyboard';
    case Mouse = 'mouse';
    case Headset = 'headset';
    case MobilePhone = 'mobile_phone';
    case Charger = 'charger';
    case DockingStation = 'docking_station';
    case AccessCard = 'access_card';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Laptop => 'Laptop/Desktop Computer',
            self::Monitor => 'Monitor',
            self::Keyboard => 'Keyboard',
            self::Mouse => 'Mouse',
            self::Headset => 'Headset',
            self::MobilePhone => 'Mobile Phone',
            self::Charger => 'Charger',
            self::DockingStation => 'Docking Station',
            self::AccessCard => 'Access Card',
            self::Other => 'Other',
        };
    }
}
