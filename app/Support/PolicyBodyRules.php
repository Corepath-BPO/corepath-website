<?php

namespace App\Support;

/**
 * Shared between the two policy requests: what counts as an empty editor, and
 * what counts as a policy document.
 */
final class PolicyBodyRules
{
    /**
     * The uploads a handbook is allowed to arrive as. Matches what the files
     * panel accepts, so a policy's document and its extras follow one rule.
     *
     * @var list<string>
     */
    public const DOCUMENT = ['file', 'max:20480', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png'];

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
