<?php

namespace App\Enums;

enum ApplicationSource: string
{
    case CompanyWebsite = 'company_website';
    case Indeed = 'indeed';
    case LinkedIn = 'linkedin';
    case Facebook = 'facebook';
    case Referral = 'referral';
    case WalkIn = 'walk_in';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CompanyWebsite => 'Company Website',
            self::Indeed => 'Indeed',
            self::LinkedIn => 'LinkedIn',
            self::Facebook => 'Facebook',
            self::Referral => 'Referral',
            self::WalkIn => 'Walk-In',
            self::Other => 'Other',
        };
    }

    /**
     * Only this case collects the free-text detail beside it.
     */
    public function requiresDetail(): bool
    {
        return $this === self::Other;
    }
}
