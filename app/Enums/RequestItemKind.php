<?php

namespace App\Enums;

enum RequestItemKind: string
{
    case Asset = 'asset';
    case Account = 'account';

    public function label(): string
    {
        return match ($this) {
            self::Asset => 'Equipment',
            self::Account => 'Account',
        };
    }
}
