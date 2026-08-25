<?php

namespace App\Support;

use Stevebauman\Purify\Facades\Purify;

/**
 * Markup written in the admin editors, made safe to print.
 *
 * Everything the rich text editor produces passes through here on the way in,
 * so a page that renders it never has to decide whether to trust it.
 */
class RichText
{
    /**
     * Sanitised markup, or null when the editor was left empty.
     *
     * An untouched editor still posts an empty paragraph. Left alone that
     * counts as content and prints a blank gap on the public page, so it is
     * flattened to null here.
     */
    public static function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = Purify::config('policy')->clean($value);

        return trim(strip_tags($clean)) === '' ? null : $clean;
    }
}
