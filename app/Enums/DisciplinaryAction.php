<?php

namespace App\Enums;

/**
 * What was decided. Ordered as the ladder is actually climbed, so a list
 * rendered in declaration order reads from lightest to heaviest.
 */
enum DisciplinaryAction: string
{
    case Nte = 'nte';
    case VerbalWarning = 'verbal_warning';
    case WrittenWarning = 'written_warning';
    case FinalWarning = 'final_warning';
    case Suspension = 'suspension';
    case Termination = 'termination';

    public function label(): string
    {
        return match ($this) {
            self::Nte => 'NTE',
            self::VerbalWarning => 'Verbal Warning',
            self::WrittenWarning => 'Written Warning',
            self::FinalWarning => 'Final Written Warning',
            self::Suspension => 'Suspension',
            self::Termination => 'Termination',
        };
    }

    /**
     * The standard "what is expected now" for this action, which the filing
     * form starts from. HR or the supervisor adjusts it to the case.
     */
    public function defaultExpectation(): string
    {
        return match ($this) {
            self::Nte => 'This is a Notice to Explain. You are asked to explain in writing, within five (5) days of receiving this notice, why no disciplinary action should be taken against you for the incident described.',
            self::VerbalWarning => 'This is a verbal warning. You are expected to correct this behavior immediately and follow company policy. A repeat may lead to a written warning.',
            self::WrittenWarning => 'This is a formal written warning. You are expected to correct this behavior immediately and comply with company policy. A repeat offense may lead to a final warning or suspension.',
            self::FinalWarning => 'This is your final warning. Any further violation of company policy may result in suspension or termination of employment.',
            self::Suspension => 'You are suspended for the period stated. Report back to work on the first working day after the suspension ends. Any further violation may result in termination of employment.',
            self::Termination => 'Your employment is terminated effective the date stated. HR will contact you about your final pay, clearance and the return of company property.',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function defaultExpectations(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $action): array => [$action->value => $action->defaultExpectation()])
            ->all();
    }

    /**
     * Whether the employee is asked to answer it in writing. Everything short
     * of termination: a dismissal is the end of the process, not a step in it.
     */
    public function expectsReply(): bool
    {
        return $this !== self::Termination;
    }

    /**
     * Whether a length belongs on this record. Only a suspension is served
     * for a length of time.
     */
    public function isServedForATime(): bool
    {
        return $this === self::Suspension;
    }

    /**
     * How heavily to mark it on screen. A verbal warning and a termination
     * should not look the same in a list, and a notice to explain is not yet
     * a sanction at all.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Nte => 'notice',
            self::VerbalWarning, self::WrittenWarning => 'warning',
            self::FinalWarning, self::Suspension, self::Termination => 'severe',
        };
    }
}
