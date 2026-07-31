<?php

namespace App\Enums;

/**
 * The supporting documents an applicant may attach. The resume is deliberately
 * absent: it is required for every application and lives in
 * job_applications.resume_path, where the screening job and the admin download
 * already expect it.
 */
enum ApplicationDocumentType: string
{
    case CoverLetter = 'cover_letter';
    case Certification = 'certification';
    case Transcript = 'transcript';
    case Portfolio = 'portfolio';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::CoverLetter => 'Cover Letter',
            self::Certification => 'Certifications / Professional Licenses',
            self::Transcript => 'Transcript of Records',
            self::Portfolio => 'Portfolio',
            self::Other => 'Other Supporting Documents',
        };
    }
}
