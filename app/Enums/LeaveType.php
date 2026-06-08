<?php

namespace App\Enums;

enum LeaveType: string
{
    case Vacation = 'vacation';
    case Sick = 'sick';
    case Emergency = 'emergency';
    case Maternity = 'maternity';
    case Paternity = 'paternity';
    case Bereavement = 'bereavement';
    case Unpaid = 'unpaid';
    case Others = 'others';

    public function label(): string
    {
        return match ($this) {
            self::Vacation => 'Vacation Leave',
            self::Sick => 'Sick Leave',
            self::Emergency => 'Emergency Leave',
            self::Maternity => 'Maternity Leave',
            self::Paternity => 'Paternity Leave',
            self::Bereavement => 'Bereavement Leave',
            self::Unpaid => 'Unpaid Leave',
            self::Others => 'Others',
        };
    }
}
