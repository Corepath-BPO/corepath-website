<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * An image under public/ as a data URI, for DomPDF.
 *
 * Paths come from the database (a staff photo's photo_path), so the resolved
 * file must still sit inside public/ -- or the public disk, which public/storage
 * links to and where uploaded photos live -- and actually be an image.
 * Anything else ("../.env", a PHP file) would otherwise be read off disk and
 * embedded in a PDF someone can download.
 */
class PublicImage
{
    public static function dataUri(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $absolute = realpath(self::localPath(ltrim($path, '/')));

        if ($absolute === false || ! is_file($absolute) || ! self::isInsideAllowedRoot($absolute)) {
            return null;
        }

        $mime = mime_content_type($absolute);

        if ($mime === false || ! Str::startsWith($mime, 'image/')) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($absolute));
    }

    /**
     * A /storage/ URL is read straight off the public disk rather than through
     * the public/storage symlink, which is gitignored and so missing wherever
     * nobody ran storage:link (CI, a fresh checkout). Without this, photos
     * silently drop out of the PDF there.
     */
    private static function localPath(string $relative): string
    {
        if (Str::startsWith($relative, 'storage/')) {
            // Joined by hand: the disk's path() throws on "../", and a bad path
            // should fall through to the root check below and return null.
            return Storage::disk('public')->path('').Str::after($relative, 'storage/');
        }

        return public_path($relative);
    }

    /**
     * realpath() follows the public/storage symlink, so an uploaded photo
     * resolves under storage/app/public rather than public/.
     */
    private static function isInsideAllowedRoot(string $absolute): bool
    {
        return collect([public_path(), Storage::disk('public')->path('')])
            ->map(fn (string $root): string|false => realpath($root))
            ->filter()
            ->contains(fn (string $root): bool => Str::startsWith($absolute, $root.DIRECTORY_SEPARATOR));
    }
}
