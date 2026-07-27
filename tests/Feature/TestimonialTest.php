<?php

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('home page receives published testimonials only', function () {
    Testimonial::factory()->create([
        'name' => 'Published Client',
        'quote' => 'This should show on the homepage.',
        'is_published' => true,
        'sort_order' => 1,
    ]);

    Testimonial::factory()->unpublished()->create([
        'name' => 'Draft Client',
        'quote' => 'This should stay hidden.',
        'sort_order' => 2,
    ]);

    $this
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('testimonials', 1)
            ->where('testimonials.0.name', 'Published Client')
        );
});

test('admins can see testimonials', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    Testimonial::factory()->create([
        'name' => 'Published Client',
        'title' => 'CEO',
        'company' => 'Acme Group',
        'quote' => 'A strong testimonial.',
        'is_published' => true,
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.testimonials.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/testimonials/Index')
            ->has('testimonials', 1)
            ->where('testimonials.0.name', 'Published Client')
            ->where('testimonials.0.company', 'Acme Group')
            ->where('testimonials.0.is_published', true)
        );
});

test('admins can create testimonials', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this
        ->actingAs($admin)
        ->from(route('admin.testimonials.index'))
        ->post(route('admin.testimonials.store'), [
            'name' => 'New Client',
            'title' => 'Founder',
            'company' => 'New Co',
            'quote' => 'A newly created testimonial.',
            'avatar_url' => 'https://example.com/avatar.jpg',
            'rating' => 5,
            'is_published' => true,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.testimonials.index'));

    expect(Testimonial::first())
        ->name->toBe('New Client')
        ->company->toBe('New Co')
        ->is_published->toBeTrue();
});

test('admins can delete testimonials', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $testimonial = Testimonial::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('admin.testimonials.index'))
        ->delete(route('admin.testimonials.destroy', $testimonial))
        ->assertRedirect(route('admin.testimonials.index'));

    expect($testimonial->fresh())->toBeNull();
});

test('dashboard counts testimonials', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    Testimonial::factory()->count(2)->create(['is_published' => true]);
    Testimonial::factory()->unpublished()->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.company.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.testimonials', 3)
            ->where('stats.publishedTestimonials', 2)
            ->etc()
        );
});
