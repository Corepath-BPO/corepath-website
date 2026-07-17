<?php

namespace App\Enums;

enum IssuanceStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Acknowledged = 'acknowledged';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending Acknowledgment',
            self::Acknowledged => 'Acknowledged',
            self::Returned => 'Returned',
        };
    }
}
