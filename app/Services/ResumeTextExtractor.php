<?php

namespace App\Services;

use Smalot\PdfParser\Parser;
use Throwable;

class ResumeTextExtractor
{
    public function __construct(private Parser $parser = new Parser) {}

    /**
     * Extract the plain text of a PDF resume, or null if it cannot be parsed.
     */
    public function extract(string $absolutePath): ?string
    {
        try {
            $text = trim($this->parser->parseFile($absolutePath)->getText());

            return $text === '' ? null : $text;
        } catch (Throwable) {
            return null;
        }
    }
}
