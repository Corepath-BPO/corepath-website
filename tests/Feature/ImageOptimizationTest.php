<?php

use App\Models\Employee;
use App\Models\JobPosting;
use App\Models\PartnerLogo;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Read a stored public path back off the disk and report its mime type and dimensions.
 *
 * @return array{mime: string, width: int, height: int}
 */
function storedImageInfo(string $publicPath): array
{
    $contents = Storage::disk('public')->get(str_replace('/storage/', '', $publicPath));
    $info = getimagesizefromstring($contents);

    return ['mime' => $info['mime'], 'width' => $info[0], 'height' => $info[1]];
}

test('uploaded partner logos are re-encoded as webp and scaled down', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.partner-logos.store'), [
            'name' => 'Wide Partner',
            'logo' => UploadedFile::fake()->image('partner.png', 2000, 1000),
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    $logo = PartnerLogo::sole();

    expect($logo->logo_path)->toEndWith('.'.ImageStorage::outputFormat());

    expect(storedImageInfo($logo->logo_path))
        ->mime->toBe('image/'.ImageStorage::outputFormat())
        ->width->toBe(480)
        ->height->toBe(240);
});

test('uploaded job banners are scaled down to the banner bounds', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.careers.store'), [
            'title' => 'Huge Banner Role',
            'department_id' => null,
            'location' => 'Remote',
            'employment_type' => 'Full-time',
            'description' => '<p>Role</p>',
            'is_published' => true,
            'closes_at' => null,
            'banner' => UploadedFile::fake()->image('banner.jpg', 4000, 2250),
        ])
        ->assertSessionHasNoErrors();

    expect(storedImageInfo(JobPosting::sole()->banner_path))
        ->mime->toBe('image/'.ImageStorage::outputFormat())
        ->width->toBe(1600)
        ->height->toBe(900);
});

test('uploaded staff photos are re-encoded as webp and scaled down', function () {
    Storage::fake('public');
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->post(route('profile.details.update'), [
            'photo' => UploadedFile::fake()->image('me.jpg', 1200, 1200),
        ])
        ->assertSessionHasNoErrors();

    expect(storedImageInfo($employee->user->fresh()->photo_path))
        ->mime->toBe('image/'.ImageStorage::outputFormat())
        ->width->toBe(512)
        ->height->toBe(512);
});

test('images smaller than the bounds are not enlarged', function () {
    Storage::fake('public');

    $path = ImageStorage::storePublicly(UploadedFile::fake()->image('small.png', 120, 60), 'partner-logos');

    expect(storedImageInfo($path))
        ->width->toBe(120)
        ->height->toBe(60);
});

test('svg uploads bypass raster processing and are stored untouched', function () {
    Storage::fake('public');

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="50"><rect width="100" height="50"/></svg>';

    $path = ImageStorage::storePublicly(UploadedFile::fake()->createWithContent('logo.svg', $svg), 'partner-logos');

    expect($path)->toEndWith('.svg')
        ->and(Storage::disk('public')->get(str_replace('/storage/', '', $path)))->toBe($svg);
});

test('the output format falls back when the GD build has no webp', function () {
    // Not all PHP builds compile GD with WebP -- Herd's FPM binary does not,
    // which made every upload 500 with "undefined function imagewebp()".
    // The chosen format has to follow what the runtime can actually encode.
    expect(ImageStorage::outputFormat())
        ->toBe(function_exists('imagewebp') ? 'webp' : 'png');
});
