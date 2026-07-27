<?php

use App\Models\PartnerLogo;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Seed a legacy (unoptimized) file on the public disk and return its public path.
 */
function legacyStoredImage(string $directory, string $name, int $width, int $height): string
{
    return '/storage/'.UploadedFile::fake()->image($name, $width, $height)->storeAs($directory, $name, 'public');
}

test('the backfill re-encodes legacy images and repoints the model', function () {
    Storage::fake('public');

    $logo = PartnerLogo::factory()->create([
        'logo_path' => legacyStoredImage('partner-logos', 'legacy.png', 2000, 1000),
    ]);

    $this->artisan('images:optimize')->assertSuccessful();

    $fresh = $logo->fresh();

    expect($fresh->logo_path)->toEndWith('.'.ImageStorage::outputFormat())
        ->and($fresh->logo_path)->not->toBe($logo->logo_path);

    Storage::disk('public')->assertMissing('partner-logos/legacy.png');
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $fresh->logo_path));

    $info = getimagesizefromstring(Storage::disk('public')->get(str_replace('/storage/', '', $fresh->logo_path)));

    expect($info['mime'])->toBe('image/'.ImageStorage::outputFormat())
        ->and($info[0])->toBe(480)
        ->and($info[1])->toBe(240);
});

test('the backfill leaves already-optimized and vector images alone', function () {
    Storage::fake('public');

    $webpLogo = PartnerLogo::factory()->create([
        'logo_path' => legacyStoredImage('partner-logos', 'already.webp', 100, 50),
    ]);

    Storage::disk('public')->put('partner-logos/vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
    $svgLogo = PartnerLogo::factory()->create(['logo_path' => '/storage/partner-logos/vector.svg']);

    $this->artisan('images:optimize')
        ->expectsOutputToContain('No stored images need optimizing.')
        ->assertSuccessful();

    expect($webpLogo->fresh()->logo_path)->toBe($webpLogo->logo_path)
        ->and($svgLogo->fresh()->logo_path)->toBe('/storage/partner-logos/vector.svg');

    Storage::disk('public')->assertExists('partner-logos/vector.svg');
});

test('the backfill dry run reports without touching anything', function () {
    Storage::fake('public');

    $user = User::factory()->create([
        'photo_path' => legacyStoredImage('staff-photos', 'legacy.jpg', 1200, 1200),
    ]);

    $this->artisan('images:optimize', ['--dry-run' => true])->assertSuccessful();

    expect($user->fresh()->photo_path)->toBe($user->photo_path);
    Storage::disk('public')->assertExists('staff-photos/legacy.jpg');
});

test('the backfill ignores paths outside the configured image directories', function () {
    Storage::fake('public');

    Storage::disk('public')->put('elsewhere/banner.png', 'not-an-image');
    $logo = PartnerLogo::factory()->create(['logo_path' => '/storage/elsewhere/banner.png']);

    $this->artisan('images:optimize')->assertSuccessful();

    expect($logo->fresh()->logo_path)->toBe('/storage/elsewhere/banner.png');
    Storage::disk('public')->assertExists('elsewhere/banner.png');
});
