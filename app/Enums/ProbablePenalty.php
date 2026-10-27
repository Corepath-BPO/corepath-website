<?php

namespace App\Enums;

/**
 * The penalty a Notice to Explain warns of -- section V of the company's form.
 * Only an NTE carries one: every other action is the decision itself.
 */
enum ProbablePenalty: string
{
    case VerbalWarning = 'verbal_warning';
    case WrittenReprimand = 'written_reprimand';
    case Suspension = 'suspension';
    case FinalWarning = 'final_warning';
    case Termination = 'termination';
    case NonRegularization = 'non_regularization';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VerbalWarning => 'Verbal Warning',
            self::WrittenReprimand => 'Written Reprimand',
            self::Suspension => 'Suspension',
            self::FinalWarning => 'Final Warning',
            self::Termination => 'Termination / Dismissal',
            self::NonRegularization => 'Non-Regularization',
            self::Other => 'Other',
        };
    }
}
