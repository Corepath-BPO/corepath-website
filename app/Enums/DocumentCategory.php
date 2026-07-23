<?php

namespace App\Enums;

enum DocumentCategory: string
{
    case Diploma = 'diploma';
    case Certificate = 'certificate';
    case Photo = 'photo';
    case Eligibility = 'eligibility';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
