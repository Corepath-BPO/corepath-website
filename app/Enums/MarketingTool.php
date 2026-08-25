<?php

namespace App\Enums;

/**
 * A self-serve tool on the contact page that a visitor can run without
 * identifying themselves.
 */
enum MarketingTool: string
{
    case ReadinessAssessment = 'readiness_assessment';
    case SavingsCalculator = 'savings_calculator';

    public function label(): string
    {
        return match ($this) {
            self::ReadinessAssessment => 'Readiness Assessment',
            self::SavingsCalculator => 'Savings Calculator',
        };
    }

    /**
     * The lead type created when someone asks for their results by email.
     */
    public function requestType(): ConsultationRequestType
    {
        return match ($this) {
            self::ReadinessAssessment => ConsultationRequestType::ReadinessAssessment,
            self::SavingsCalculator => ConsultationRequestType::SavingsCalculator,
        };
    }
}
