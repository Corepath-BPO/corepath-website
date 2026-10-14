<?php

namespace App\Enums;

/**
 * What HR has said about a required document without a file to show for it.
 */
enum DocumentMark: string
{
    case Received = 'received';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::NotApplicable => 'N/A',
        };
    }
}
