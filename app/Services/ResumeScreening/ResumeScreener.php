<?php

namespace App\Services\ResumeScreening;

interface ResumeScreener
{
    /**
     * Analyze a resume PDF against a job posting and return a fit score + summary.
     */
    public function screen(string $pdfAbsolutePath, string $jobTitle, string $jobDescription): ScreeningResult;
}
