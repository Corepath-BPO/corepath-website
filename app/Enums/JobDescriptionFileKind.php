<?php

namespace App\Enums;

/**
 * What a file filed with a job description is.
 *
 * An addendum changes the job after it was written and signed, so it is
 * listed apart from the signed copy and the SOPs rather than among them.
 */
enum JobDescriptionFileKind: string
{
    case Document = 'document';
    case Addendum = 'addendum';

    public function label(): string
    {
        return match ($this) {
            self::Document => 'Document',
            self::Addendum => 'Addendum',
        };
    }
}
