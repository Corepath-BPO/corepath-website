<?php

namespace App\Enums;

/**
 * Where one required document stands for one employee. Resolved by
 * DocumentChecklist in this precedence: an upload beats any mark, Received
 * beats N/A only because a row can hold one mark, Missing is what is left.
 */
enum DocumentStatus: string
{
    case Uploaded = 'uploaded';
    case Received = 'received';
    case NotApplicable = 'not_applicable';
    case Missing = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'Uploaded',
            self::Received => 'Received by HR',
            self::NotApplicable => 'N/A',
            self::Missing => 'Missing',
        };
    }

    /**
     * Whether HR's mark is what put it in this state.
     */
    public function isHrMark(): bool
    {
        return $this === self::Received || $this === self::NotApplicable;
    }

    public function isSubmitted(): bool
    {
        return $this === self::Uploaded || $this === self::Received;
    }
}
