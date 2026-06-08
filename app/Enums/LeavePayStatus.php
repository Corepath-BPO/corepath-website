<?php

namespace App\Enums;

enum LeavePayStatus: string
{
    case WithPay = 'with_pay';
    case WithoutPay = 'without_pay';

    public function label(): string
    {
        return match ($this) {
            self::WithPay => 'Approved with Pay',
            self::WithoutPay => 'Approved without Pay',
        };
    }
}
