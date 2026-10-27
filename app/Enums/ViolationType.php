<?php

namespace App\Enums;

/**
 * Why the violation matters to the company, as HR's due-process tracker
 * classed it. A record may be both.
 */
enum ViolationType: string
{
    case ImpactOnOperations = 'impact_on_operations';
    case DamageOrRisk = 'damage_or_risk';

    public function label(): string
    {
        return match ($this) {
            self::ImpactOnOperations => 'Impact on company operations',
            self::DamageOrRisk => 'Resulting damage or risk',
        };
    }
}
