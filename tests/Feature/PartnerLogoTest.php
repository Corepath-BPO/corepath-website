<?php

use App\Models\PartnerLogo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

test('admins can create partner logos', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->post(route('admin.partner-logos.store'), [
            'name' => 'New Partner',
            'logo_path' => '/new-partner.png',
            'is_active' => true,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.partner-logos.index'));

    expect(PartnerLogo::first())
        ->name->toBe('New Partner')
        ->logo_path->toBe('/new-partner.png')
        ->is_active->toBeTrue();
});

test('admins can update partner logos', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $logo = PartnerLogo::factory()->create([
        'name' => 'Old Name',
        'logo_path' => '/old.png',
    ]);

    $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->put(route('admin.partner-logos.update', $logo), [
            'name' => 'New Name',
            'logo_path' => '/new.png',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.partner-logos.index'));

    expect($logo->fresh())
        ->name->toBe('New Name')
        ->logo_path->toBe('/new.png')
        ->is_active->toBeFalse();
});

test('admins can delete partner logos', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $logo = PartnerLogo::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('admin.partner-logos.index'))
        ->delete(route('admin.partner-logos.destroy', $logo))
        ->assertRedirect(route('admin.partner-logos.index'));

    expect($logo->fresh())->toBeNull();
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
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.partnerLogos', 4)
            ->where('stats.activePartnerLogos', 3)
        );
});
