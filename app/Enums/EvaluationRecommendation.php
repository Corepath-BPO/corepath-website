<?php

namespace App\Enums;

/**
 * What HR proposes should happen after an appraisal.
 *
 * Ordered from the most positive outcome to the least, so a list rendered in
 * declaration order reads the way the conversation goes.
 *
 * This records a decision; it changes nothing. EmploymentStatus has no
 * Probationary or Regular case to move somebody into and the application
 * tracks no probation period, so "Regularize" here is a written outcome HR
 * acts on outside the system. The module must not pretend otherwise.
 */
enum EvaluationRecommendation: string
{
    case Promote = 'promote';
    case Regularize = 'regularize';
    case Retain = 'retain';
    case PerformanceImprovementPlan = 'performance_improvement_plan';
    case Separate = 'separate';

    public function label(): string
    {
        return match ($this) {
            self::Promote => 'Recommend for promotion',
            self::Regularize => 'Recommend for regularization',
            self::Retain => 'Retain in current role',
            self::PerformanceImprovementPlan => 'Place on a performance improvement plan',
            self::Separate => 'Recommend separation',
        };
    }

    /**
     * A short form for a badge, where the full sentence will not fit.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Promote => 'Promote',
            self::Regularize => 'Regularize',
            self::Retain => 'Retain',
            self::PerformanceImprovementPlan => 'Improvement plan',
            self::Separate => 'Separate',
        };
    }

    /**
     * How heavily to mark it on screen. A promotion and a separation should
     * not look the same in a list.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Promote, self::Regularize => 'good',
            self::Retain => 'fair',
            self::PerformanceImprovementPlan, self::Separate => 'poor',
        };
    }
}
