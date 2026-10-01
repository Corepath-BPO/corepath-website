<?php

use App\Support\PublicImage;

it('embeds an image that lives under public', function (): void {
    expect(PublicImage::dataUri('/logo.png'))->toStartWith('data:image/png;base64,');
});

it('refuses a path that climbs out of public', function (): void {
    expect(PublicImage::dataUri('../.env'))->toBeNull()
        ->and(PublicImage::dataUri('/../composer.json'))->toBeNull();
});

it('refuses a file under public that is not an image', function (): void {
    expect(PublicImage::dataUri('index.php'))->toBeNull();
});

it('returns null for a missing or empty path', function (): void {
    expect(PublicImage::dataUri(null))->toBeNull()
        ->and(PublicImage::dataUri('/no/such/photo.jpg'))->toBeNull();
});
