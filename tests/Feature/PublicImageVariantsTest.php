<?php

/**
 * OptimizedPicture.vue points a <source> at the .avif and .webp beside every
 * root-level public JPEG. A browser that picks a missing source shows a broken
 * image instead of falling back to the JPEG, so every one must exist and be a
 * real image of the right type.
 */
test('every public jpeg ships with decodable avif and webp siblings', function () {
    $jpegs = glob(public_path('*.{jpg,jpeg}'), GLOB_BRACE);

    expect($jpegs)->not->toBeEmpty();

    foreach ($jpegs as $jpeg) {
        $base = preg_replace('/\.jpe?g$/i', '', $jpeg);

        foreach (['avif' => 'image/avif', 'webp' => 'image/webp'] as $extension => $mime) {
            $variant = "{$base}.{$extension}";

            expect(file_exists($variant))->toBeTrue(basename($variant).' is missing');
            expect(mime_content_type($variant))->toBe($mime, basename($variant).' is not '.$mime);
        }
    }
});
