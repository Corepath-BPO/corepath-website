<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class ImageStorage
{
    /**
     * WebP quality applied to every optimized image.
     */
    private const QUALITY = 80;

    /**
     * Maximum bounds, in pixels, for each public image directory.
     *
     * @var array<string, array{int, int}>
     */
    public const BOUNDS = [
        'staff-photos' => [512, 512],
        'partner-logos' => [480, 240],
        'job-banners' => [1600, 900],
        'post-covers' => [1600, 900],
        // Body images are not cropped to a banner shape: a portrait photo or a
        // tall screenshot inside an article is legitimate, so both dimensions
        // get the same generous bound.
        'post-images' => [1600, 1600],
    ];

    /**
     * The output format to encode uploads as.
     *
     * WebP where the GD build supports it, PNG otherwise. A PHP built without
     * WebP has no imagewebp(), and asking for it throws mid-request -- every
     * upload 500s over a missing codec. PNG rather than JPEG for the fallback
     * because partner logos have transparency, and flattening those onto a
     * background is a worse failure than a larger file.
     */
    public static function outputFormat(): string
    {
        return function_exists('imagewebp') ? 'webp' : 'png';
    }

    /**
     * Scale an uploaded image down, re-encode it, and store it on the public disk.
     *
     * The image is never enlarged, EXIF orientation is applied, and vector uploads are
     * stored untouched because raster drivers cannot decode them.
     *
     * Returns the public URL path, e.g. "/storage/staff-photos/9f2c....webp".
     */
    public static function storePublicly(UploadedFile $file, string $directory): string
    {
        if (self::isVector($file)) {
            return '/storage/'.$file->store($directory, 'public');
        }

        [$maxWidth, $maxHeight] = self::boundsFor($directory);

        $path = Image::fromUpload($file)
            ->orient()
            ->scale($maxWidth, $maxHeight)
            ->optimize(format: self::outputFormat(), quality: self::QUALITY)
            ->storePublicly($directory, 'public');

        if ($path === false) {
            throw new RuntimeException("Unable to store the optimized image in [{$directory}].");
        }

        return '/storage/'.$path;
    }

    /**
     * Delete a previously stored public image.
     *
     * Takes the same "/storage/..." path storePublicly returns, so callers do
     * not have to know how the prefix maps onto the disk. Ignores anything
     * that is not one of ours -- a seeded or hand-written path must not be
     * deleted by accident.
     */
    public static function deletePublicly(?string $publicPath): void
    {
        if ($publicPath === null || ! str_starts_with($publicPath, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(self::toDiskPath($publicPath));
    }

    /**
     * Re-encode an image already held on the public disk, removing the original file.
     *
     * Accepts and returns a public URL path, e.g. "/storage/partner-logos/9f2c....webp".
     */
    public static function optimizeStored(string $publicPath): string
    {
        $path = self::toDiskPath($publicPath);
        $directory = dirname($path);
        [$maxWidth, $maxHeight] = self::boundsFor($directory);

        $optimized = Image::fromStorage($path, 'public')
            ->orient()
            ->scale($maxWidth, $maxHeight)
            ->optimize(format: self::outputFormat(), quality: self::QUALITY)
            ->storePublicly($directory, 'public');

        if ($optimized === false) {
            throw new RuntimeException("Unable to re-encode the stored image [{$path}].");
        }

        Storage::disk('public')->delete($path);

        return '/storage/'.$optimized;
    }

    /**
     * Strip the public URL prefix to get the path relative to the public disk.
     */
    public static function toDiskPath(string $publicPath): string
    {
        return str_replace('/storage/', '', $publicPath);
    }

    /**
     * Resolve the maximum bounds configured for a public image directory.
     *
     * @return array{int, int}
     */
    private static function boundsFor(string $directory): array
    {
        return self::BOUNDS[$directory]
            ?? throw new InvalidArgumentException("No image bounds are configured for [{$directory}].");
    }

    /**
     * Determine whether the upload is a vector image that must bypass raster processing.
     */
    private static function isVector(UploadedFile $file): bool
    {
        $extension = $file->guessExtension() ?? $file->getClientOriginalExtension();

        return strtolower($extension) === 'svg';
    }
}
