<?php

use App\Models\PartnerLogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('home page receives active partner logos only', function () {
    PartnerLogo::factory()->create([
        'name' => 'Active Co',
        'logo_path' => '/active.png',
        'is_active' => true,
    ]);

    PartnerLogo::factory()->inactive()->create([
        'name' => 'Hidden Co',
    ]);

    $this
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('partnerLogos', 1)
            ->where('partnerLogos.0.name', 'Active Co')
            ->where('partnerLogos.0.src', '/active.png')
        );
});

test('home page returns partner logos sorted alphabetically', function () {
    PartnerLogo::factory()->create(['name' => 'Charlie Co', 'logo_path' => '/c.png']);
    PartnerLogo::factory()->create(['name' => 'Alpha Co', 'logo_path' => '/a.png']);
    PartnerLogo::factory()->create(['name' => 'Bravo Co', 'logo_path' => '/b.png']);

    $this
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('partnerLogos.0.name', 'Alpha Co')
            ->where('partnerLogos.1.name', 'Bravo Co')
            ->where('partnerLogos.2.name', 'Charlie Co')
        );
});

test('admins can see partner logos', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    PartnerLogo::factory()->create([
        'name' => 'Acme Logo',
        'logo_path' => '/acme.png',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.partner-logos.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/partner-logos/Index')
            ->has('partnerLogos', 1)
            ->where('partnerLogos.0.name', 'Acme Logo')
            ->where('partnerLogos.0.logo_path', '/acme.png')
        );
});

test('admins can upload a new partner logo', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $file = UploadedFile::fake()->image('partner.png', 200, 100);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->post(route('admin.partner-logos.store'), [
            'name' => 'New Partner',
            'logo' => $file,
            'is_active' => true,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.partner-logos.index'));

    $logo = PartnerLogo::first();

    expect($logo)->not->toBeNull()
        ->and($logo->name)->toBe('New Partner')
        ->and($logo->is_active)->toBeTrue()
        ->and($logo->logo_path)->toStartWith('/storage/partner-logos/');

    Storage::disk('public')->assertExists(
        str_replace('/storage/', '', $logo->logo_path),
    );
});

test('store rejects non-image uploads', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->post(route('admin.partner-logos.store'), [
            'name' => 'Bad Upload',
            'logo' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
            'is_active' => true,
        ])
        ->assertSessionHasErrors('logo');

    expect(PartnerLogo::count())->toBe(0);
});

test('admins can update a partner logo without replacing the file', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $logo = PartnerLogo::factory()->create([
        'name' => 'Old Name',
        'logo_path' => '/storage/partner-logos/old.png',
    ]);

    $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->put(route('admin.partner-logos.update', $logo), [
            'name' => 'New Name',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.partner-logos.index'));

    expect($logo->fresh())
        ->name->toBe('New Name')
        ->logo_path->toBe('/storage/partner-logos/old.png')
        ->is_active->toBeFalse();
});

test('admins can replace a partner logo file', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $original = UploadedFile::fake()->image('original.png');
    $originalPath = $original->store('partner-logos', 'public');
    $logo = PartnerLogo::factory()->create([
        'logo_path' => '/storage/'.$originalPath,
    ]);

    Storage::disk('public')->assertExists($originalPath);

    $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->put(route('admin.partner-logos.update', $logo), [
            'name' => $logo->name,
            'logo' => UploadedFile::fake()->image('replacement.png'),
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.partner-logos.index'));

    $fresh = $logo->fresh();

    expect($fresh->logo_path)
        ->toStartWith('/storage/partner-logos/')
        ->not->toBe('/storage/'.$originalPath);

    Storage::disk('public')->assertMissing($originalPath);
    Storage::disk('public')->assertExists(
        str_replace('/storage/', '', $fresh->logo_path),
    );
});

test('deleting a logo removes the stored file', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $file = UploadedFile::fake()->image('to-delete.png');
    $path = $file->store('partner-logos', 'public');
    $logo = PartnerLogo::factory()->create([
        'logo_path' => '/storage/'.$path,
    ]);

    $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->delete(route('admin.partner-logos.destroy', $logo))
        ->assertRedirect(route('admin.partner-logos.index'));

    expect($logo->fresh())->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('non-admin users cannot access partner logo admin', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this
        ->actingAs($user)
        ->get(route('admin.partner-logos.index'))
        ->assertForbidden();
});

test('dashboard counts partner logos', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    PartnerLogo::factory()->count(3)->create(['is_active' => true]);
    PartnerLogo::factory()->inactive()->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.company.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.partnerLogos', 4)
            ->where('stats.activePartnerLogos', 3)
            ->etc()
        );
});

test('the home page receives each partner website to link to', function () {
    PartnerLogo::factory()->linked('https://texasrenters.com')->create([
        'name' => 'Linked Co',
        'logo_path' => '/linked.png',
    ]);
    PartnerLogo::factory()->create([
        'name' => 'Unlinked Co',
        'logo_path' => '/unlinked.png',
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('partnerLogos.0.name', 'Linked Co')
            ->where('partnerLogos.0.href', 'https://texasrenters.com')
            // Null rather than absent: the page renders a plain span for these
            // instead of an anchor pointing nowhere.
            ->where('partnerLogos.1.href', null)
        );
});

test('admins can set and clear a partner website', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);
    $logo = PartnerLogo::factory()->create([
        'name' => 'Acme',
        'logo_path' => '/storage/partner-logos/acme.png',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->put(route('admin.partner-logos.update', $logo), [
            'name' => 'Acme',
            'website_url' => 'https://acme.test',
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($logo->fresh()->website_url)->toBe('https://acme.test');

    $this->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->put(route('admin.partner-logos.update', $logo), [
            'name' => 'Acme',
            'website_url' => null,
            'is_active' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($logo->fresh()->website_url)->toBeNull();
});

test('a partner website must be a real http url', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->post(route('admin.partner-logos.store'), [
            'name' => 'Bad Link',
            'logo' => UploadedFile::fake()->image('partner.png'),
            'website_url' => 'javascript:alert(1)',
            'is_active' => true,
        ])
        ->assertSessionHasErrors('website_url');

    expect(PartnerLogo::count())->toBe(0);
});

test('the admin list exposes each partner website', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    PartnerLogo::factory()->linked('https://acme.test')->create(['name' => 'Acme']);

    $this->actingAs($admin)
        ->get(route('admin.partner-logos.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('partnerLogos.0.website_url', 'https://acme.test')
        );
});
