<?php

namespace App\Enums;

enum SalaryChangeType: string
{
    case Initial = 'initial';
    case Increase = 'increase';
    case Promotion = 'promotion';
    case Adjustment = 'adjustment';
    case Decrease = 'decrease';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Starting Salary',
            self::Increase => 'Merit Increase',
            self::Promotion => 'Promotion',
            self::Adjustment => 'Adjustment',
            self::Decrease => 'Decrease',
        };
    }
}
