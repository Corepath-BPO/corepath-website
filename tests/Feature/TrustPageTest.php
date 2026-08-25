<?php

use App\Models\TrustPage;
use App\Models\TrustSection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * Production deploys run migrations and nothing else, so the shipped content
 * has to arrive with the table rather than with a seeder somebody remembers to
 * run. A due diligence page that goes live empty is worse than no page at all.
 */
test('the security page ships with its default content already written', function () {
    $this
        ->get(route('security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Security')
            ->where('heading', config('trust.page.heading'))
            ->has('sections', count(config('trust.sections')))
            ->where('sections.0.title', 'Confidentiality & Contracts')
            ->where('sections.4.title', 'Philippine Employment Compliance')
        );
});

test('the security page covers every control a U.S. buyer asks about', function (string $topic) {
    $body = collect(config('trust.sections'))
        ->flatMap(fn (array $section): array => [$section['title'], $section['summary'], ...$section['items']])
        ->implode(' ');

    expect(str_contains(strtolower($body), strtolower($topic)))->toBeTrue();
})->with([
    'non-disclosure',
    'NBI clearance',
    'company-owned workstations',
    'Multi-factor authentication',
    'least-privilege',
    'backups',
    'fiber',
    'Starlink',
    'Generator',
    'DOLE',
    'SSS, PhilHealth, and Pag-IBIG',
]);

/**
 * Every other public hero picks one word out in the brand green. This heading
 * is admin-editable, so which word gets it is editable too.
 */
test('the heading carries the word printed in the brand green', function () {
    $this
        ->get(route('security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('headingHighlight', 'Reliability')
        );
});

test('an admin can change which word is highlighted', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->put(route('admin.trust.update'), [
            'heading' => 'Security, Reliability & Compliance',
            'heading_highlight' => 'Compliance',
        ])
        ->assertSessionHasNoErrors();

    expect(TrustPage::current()->heading_highlight)->toBe('Compliance');
});

test('the security page shows sections in their set order', function () {
    TrustSection::query()->delete();

    TrustSection::factory()->create(['title' => 'Second', 'sort_order' => 2]);
    TrustSection::factory()->create(['title' => 'First', 'sort_order' => 1]);

    $this
        ->get(route('security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections', 2)
            ->where('sections.0.title', 'First')
            ->where('sections.1.title', 'Second')
        );
});

test('a hidden section is kept off the public page', function () {
    TrustSection::query()->delete();

    TrustSection::factory()->create(['title' => 'Shown']);
    TrustSection::factory()->unpublished()->create(['title' => 'Hidden']);

    $this
        ->get(route('security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections', 1)
            ->where('sections.0.title', 'Shown')
        );
});

test('what an admin writes is what the public page shows', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->put(route('admin.trust.update'), [
            'heading' => 'How We Protect Your Business',
            'intro' => '<p>The <strong>controls</strong> behind the access you give us.</p>',
        ])
        ->assertSessionHasNoErrors();

    $this
        ->get(route('security'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('heading', 'How We Protect Your Business')
            ->where('intro', '<p>The <strong>controls</strong> behind the access you give us.</p>')
        );
});

/**
 * The editors write markup, and the public page prints it as markup. That is
 * only safe because it is sanitised on the way in rather than on the way out.
 */
test('markup written in the editor is sanitised before it is stored', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->put(route('admin.trust.update'), [
            'heading' => 'Security',
            'intro' => '<p>Read our <a href="/security">controls</a>.</p><script>alert(1)</script>',
        ])
        ->assertSessionHasNoErrors();

    $intro = TrustPage::current()->intro;

    expect($intro)
        ->toContain('<a href="/security">controls</a>')
        ->not->toContain('<script>')
        ->not->toContain('alert(1)');
});

test('a section summary is sanitised the same way', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->post(route('admin.trust.sections.store'), [
            'title' => 'Vendor Review',
            'icon' => 'shield-check',
            'summary' => '<p>Reviewed <em>annually</em>.</p><script>alert(1)</script>',
            'items' => 'Subcontractors are reviewed annually.',
        ])
        ->assertSessionHasNoErrors();

    expect(TrustSection::query()->where('title', 'Vendor Review')->value('summary'))
        ->toContain('<em>annually</em>')
        ->not->toContain('<script>');
});

/**
 * An untouched editor still posts an empty paragraph. Stored as-is it would
 * count as content and print a blank gap on the public page.
 */
test('an editor left empty stores nothing rather than an empty paragraph', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->put(route('admin.trust.update'), [
            'heading' => 'Security',
            'intro' => '<p></p>',
        ])
        ->assertSessionHasNoErrors();

    expect(TrustPage::current()->intro)->toBeNull();
});

test('admins reach the editor with the sections and the icon choices', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->get(route('admin.trust.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/trust/Index')
            ->has('sections', count(config('trust.sections')))
            ->where('sections.0.is_default', true)
            ->has('iconOptions')
            ->where('page.heading', config('trust.page.heading'))
        );
});

test('an admin without the company module cannot reach the editor', function () {
    $admin = User::factory()->admin()->withModules(['hr'])->create();

    $this->actingAs($admin)->get(route('admin.trust.index'))->assertForbidden();
});

test('staff cannot reach the editor', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('admin.trust.index'))->assertForbidden();
});

/**
 * The editor writes the points one per line because that is how they read on
 * the page. Splitting them is the request's job, so the model stores a list.
 */
test('the controls are written one per line and stored as a list', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->post(route('admin.trust.sections.store'), [
            'title' => 'Data Retention',
            'icon' => 'database-backup',
            'summary' => 'What we keep, and for how long.',
            'items' => "Client files stay in your systems.\n\n  Backups are retained for 30 days.  \n",
            'is_published' => true,
        ])
        ->assertSessionHasNoErrors();

    $section = TrustSection::query()->where('title', 'Data Retention')->sole();

    expect($section->items)->toBe([
        'Client files stay in your systems.',
        'Backups are retained for 30 days.',
    ]);
    expect($section->slug)->toBe('data-retention');
    expect($section->icon->value)->toBe('database-backup');
});

test('a section needs at least one control', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->from(route('admin.trust.index'))
        ->post(route('admin.trust.sections.store'), [
            'title' => 'Empty',
            'icon' => 'lock',
            'items' => "\n   \n",
        ])
        ->assertSessionHasErrors('items');

    expect(TrustSection::query()->where('title', 'Empty')->exists())->toBeFalse();
});

test('an unknown icon is refused', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->from(route('admin.trust.index'))
        ->post(route('admin.trust.sections.store'), [
            'title' => 'Odd Icon',
            'icon' => 'skull',
            'items' => 'One control.',
        ])
        ->assertSessionHasErrors('icon');
});

/**
 * The slug is the section's anchor link on the public page. Retitling a
 * section must not break a link somebody has already sent to their reviewer.
 */
test('retitling a section keeps its anchor link', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $section = TrustSection::factory()->create(['title' => 'Vendor Review', 'slug' => 'vendor-review']);

    $this
        ->actingAs($admin)
        ->put(route('admin.trust.sections.update', $section), [
            'title' => 'Vendor Review & Oversight',
            'icon' => 'user-check',
            'summary' => 'Updated.',
            'items' => 'Subcontractors are reviewed annually.',
        ])
        ->assertSessionHasNoErrors();

    expect($section->refresh()->title)->toBe('Vendor Review & Oversight');
    expect($section->slug)->toBe('vendor-review');
});

test('a section named like a shipped one gets its own anchor', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this
        ->actingAs($admin)
        ->post(route('admin.trust.sections.store'), [
            'title' => 'Access Control',
            'icon' => 'lock',
            'items' => 'Least privilege.',
        ])
        ->assertSessionHasNoErrors();

    expect(TrustSection::query()->where('title', 'Access Control')->value('slug'))
        ->toBe('access-control-2');
});

test('a section can be hidden and shown again', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $section = TrustSection::factory()->create();

    $this->actingAs($admin)->post(route('admin.trust.sections.toggle', $section));
    expect($section->refresh()->is_published)->toBeFalse();

    $this->actingAs($admin)->post(route('admin.trust.sections.toggle', $section));
    expect($section->refresh()->is_published)->toBeTrue();
});

test('sections can be reordered', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    TrustSection::query()->delete();

    $first = TrustSection::factory()->create(['sort_order' => 1]);
    $second = TrustSection::factory()->create(['sort_order' => 2]);

    $this
        ->actingAs($admin)
        ->post(route('admin.trust.sections.reorder'), ['ids' => [$second->id, $first->id]])
        ->assertSessionHasNoErrors();

    expect($second->refresh()->sort_order)->toBe(1);
    expect($first->refresh()->sort_order)->toBe(2);
});

test('a section can be deleted', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $section = TrustSection::factory()->create();

    $this->actingAs($admin)->delete(route('admin.trust.sections.destroy', $section));

    expect(TrustSection::query()->whereKey($section->id)->exists())->toBeFalse();
});

/**
 * Restoring puts back what CorePathBPO ships. It is not a reset button: a
 * section the company wrote for itself survives, because losing it would be a
 * surprise nobody asked for.
 */
test('restoring defaults rewrites the shipped sections and spares the rest', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    TrustSection::query()->where('slug', 'screening')->delete();
    TrustSection::query()->where('slug', 'compliance')->update(['title' => 'Edited beyond recognition']);
    TrustPage::current()->update(['heading' => 'Something else entirely']);
    $custom = TrustSection::factory()->create(['slug' => 'our-own', 'title' => 'Our Own Section']);

    $this
        ->actingAs($admin)
        ->post(route('admin.trust.restore-defaults'))
        ->assertSessionHasNoErrors();

    expect(TrustPage::current()->heading)->toBe(config('trust.page.heading'));
    expect(TrustSection::query()->where('slug', 'screening')->exists())->toBeTrue();
    expect(TrustSection::query()->where('slug', 'compliance')->value('title'))
        ->toBe('Philippine Employment Compliance');
    expect(TrustSection::query()->whereKey($custom->id)->value('title'))->toBe('Our Own Section');
});

test('a staff member cannot restore defaults', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->post(route('admin.trust.restore-defaults'))->assertForbidden();
});
