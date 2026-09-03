<?php

namespace App\Support;

/**
 * Shared between the two policy requests: what counts as an empty editor, and
 * what counts as a policy document.
 */
final class PolicyBodyRules
{
    /**
     * The uploads a handbook is allowed to arrive as: PDF, and nothing else.
     *
     * Staff read policies in place and cannot download them, and a PDF is the
     * only upload a browser renders inline -- a Word or Excel file would be a
     * policy nobody could open. `mimetypes` checks the bytes rather than
     * trusting a name, so a renamed .docx is turned away too.
     *
     * @var list<string>
     */
    public const DOCUMENT = ['file', 'max:20480', 'mimes:pdf', 'mimetypes:application/pdf'];

    /**
     * An untouched rich-text editor posts markup rather than nothing -- an
     * empty paragraph, a stray break. Read as nothing so "written out or
     * uploaded" can be decided on the value alone.
     *
     * Text is the whole test because the policy purifier allows no images: a
     * body with nothing but a picture in it would be purified away to nothing
     * regardless, so it is empty here too.
     */
    public static function normalize(mixed $body): ?string
    {
        $body = (string) $body;

        return trim(strip_tags($body)) === '' ? null : $body;
    }
}
