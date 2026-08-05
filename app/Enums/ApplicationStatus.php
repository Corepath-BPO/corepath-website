<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case Reviewing = 'reviewing';
    case Shortlisted = 'shortlisted';
    case Interviewing = 'interviewing';
    case Rejected = 'rejected';
    case Hired = 'hired';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewing => 'Reviewing',
            self::Shortlisted => 'Shortlisted',
            self::Interviewing => 'Interviewing',
            self::Rejected => 'Rejected',
            self::Hired => 'Hired',
        };
    }

    /**
     * Whether moving an application *into* this status emails the applicant.
     *
     * New is excluded because the acknowledgement is sent when the application
     * is submitted, not on a transition -- a reviewer moving a record back to
     * New should not re-send it. Hired is excluded because an offer is made
     * personally, and an automated "you're hired" would arrive ahead of it.
     */
    public function notifiesApplicant(): bool
    {
        return match ($this) {
            self::Reviewing, self::Shortlisted, self::Interviewing, self::Rejected => true,
            self::New, self::Hired => false,
        };
    }
}
