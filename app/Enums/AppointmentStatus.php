<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Permanent = 'permanent';
    case Temporary = 'temporary';
    case Casual = 'casual';
    case Contractual = 'contractual';
    case JobOrder = 'job_order';
    case CoTerminous = 'co_terminous';

    public function label(): string
    {
        return match ($this) {
            self::JobOrder => 'Job Order',
            self::CoTerminous => 'Co-Terminous',
            default => ucfirst($this->value),
        };
    }
}
