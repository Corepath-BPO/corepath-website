<?php

namespace App\Services\ResumeScreening;

class ScreeningResult
{
    public function __construct(
        public int $score,
        public string $summary,
    ) {}
}
