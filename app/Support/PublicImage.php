<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * An image under public/ as a data URI, for DomPDF.
 *
 * Paths come from the database (a staff photo's photo_path), so the resolved
 * file must still sit inside public/ and actually be an image. Anything else
 * -- "../.env", a PHP file -- would otherwise be read off disk and embedded
 * in a PDF someone can download.
 */
class PublicImage
{
    public static function dataUri(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $root = realpath(public_path());
        $absolute = realpath(public_path(ltrim($path, '/')));

        if ($root === false || $absolute === false || ! is_file($absolute)
            || ! Str::startsWith($absolute, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        $mime = mime_content_type($absolute);

        if ($mime === false || ! Str::startsWith($mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($absolute));
    }
}
