<?php

namespace App\Enums;

enum LdType: string
{
    case Managerial = 'managerial';
    case Supervisory = 'supervisory';
    case Technical = 'technical';
    case Foundation = 'foundation';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
