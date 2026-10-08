<?php

use App\Support\PublicImage;
use Illuminate\Support\Facades\Storage;

it('embeds an image that lives under public', function (): void {
    expect(PublicImage::dataUri('/logo.png'))->toStartWith('data:image/png;base64,');
});

it('refuses a path that climbs out of public', function (): void {
    expect(PublicImage::dataUri('../.env'))->toBeNull()
        ->and(PublicImage::dataUri('/../composer.json'))->toBeNull()
        ->and(PublicImage::dataUri('/storage/../../../.env'))->toBeNull();
});

it('refuses a file under public that is not an image', function (): void {
    expect(PublicImage::dataUri('index.php'))->toBeNull();
});

it('returns null for a missing or empty path', function (): void {
    expect(PublicImage::dataUri(null))->toBeNull()
        ->and(PublicImage::dataUri('/no/such/photo.jpg'))->toBeNull();
});

it('embeds a staff photo stored on the public disk behind the storage symlink', function (): void {
    $relative = 'staff-photos/public-image-test-'.uniqid().'.png';
    Storage::disk('public')->put($relative, (string) file_get_contents(public_path('logo.png')));

    try {
        expect(PublicImage::dataUri('/storage/'.$relative))->toStartWith('data:image/png;base64,');
    } finally {
        Storage::disk('public')->delete($relative);
    }
});

it('refuses a file on the public disk that is not an image', function (): void {
    $relative = 'staff-photos/public-image-test-'.uniqid().'.txt';
    Storage::disk('public')->put($relative, 'not an image');

    try {
        expect(PublicImage::dataUri('/storage/'.$relative))->toBeNull();
    } finally {
        Storage::disk('public')->delete($relative);
    }
});
