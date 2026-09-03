<?php

use App\Enums\PolicyCategory;
use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use App\Models\CompanyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('staff see published policies grouped by category', function () {
    $staff = User::factory()->staff()->create();

    CompanyPolicy::factory()->category(PolicyCategory::Conduct)->create([
        'title' => 'Code of Conduct',
        'slug' => 'code-of-conduct',
    ]);
    CompanyPolicy::factory()->draft()->create([
        'title' => 'Unfinished Policy',
        'slug' => 'unfinished-policy',
    ]);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company-policies/Index')
            ->has('groups', 1)
            ->where('groups.0.label', 'Code of Conduct')
            ->has('groups.0.policies', 1)
            ->where('groups.0.policies.0.title', 'Code of Conduct')
        );
});

test('the mission and vision reach staff only once written', function () {
    $staff = User::factory()->staff()->create();

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('profile', null));

    CompanyProfile::current()->update(['mission' => '<p>To serve.</p>']);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.mission', '<p>To serve.</p>')
        );
});

test('staff can read a published policy but not a draft', function () {
    $staff = User::factory()->staff()->create();

    $published = CompanyPolicy::factory()->create(['slug' => 'attendance']);
    $draft = CompanyPolicy::factory()->draft()->create(['slug' => 'secret-plan']);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.show', $published))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company-policies/Show')
            ->where('policy.slug', 'attendance')
        );

    $this
        ->actingAs($staff)
        ->get(route('company-policies.show', $draft))
        ->assertNotFound();
});

test('guests cannot read the handbook', function () {
    $policy = CompanyPolicy::factory()->create();

    $this->get(route('company-policies.index'))->assertRedirect(route('login'));
    $this->get(route('company-policies.show', $policy))->assertRedirect(route('login'));
});

test('staff have no route that downloads a policy attachment', function () {
    Storage::fake('local');
    $staff = User::factory()->staff()->create();

    $policy = CompanyPolicy::factory()->create();
    Storage::disk('local')->put('company-policies/handbook.pdf', 'the handbook');

    $attachment = CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'file_path' => 'company-policies/handbook.pdf',
        'original_name' => 'handbook.pdf',
        'mime_type' => 'application/pdf',
    ]);

    // The handbook is the company's document. Staff read it in place; nothing
    // hands them a copy to keep or pass on.
    $this
        ->actingAs($staff)
        ->get("/my/company-policies/{$policy->slug}/attachments/{$attachment->id}")
        ->assertNotFound();

    // Nor through the admin route, which the module gate holds shut.
    $this
        ->actingAs($staff)
        ->get(route('admin.company-policies.attachments.show', [$policy, $attachment]))
        ->assertForbidden();
});

test('an admin can download an attachment they published', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $policy = CompanyPolicy::factory()->create();
    Storage::disk('local')->put('company-policies/handbook.pdf', 'the handbook');

    $attachment = CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'file_path' => 'company-policies/handbook.pdf',
        'original_name' => 'handbook.pdf',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('admin.company-policies.attachments.show', [$policy, $attachment]))
        ->assertOk()
        ->assertDownload('handbook.pdf');
});

test('staff can read a pdf attachment in place instead of downloading it', function () {
    Storage::fake('local');
    $staff = User::factory()->staff()->create();

    $policy = CompanyPolicy::factory()->create();
    Storage::disk('local')->put('company-policies/handbook.pdf', 'the handbook');

    $attachment = CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'file_path' => 'company-policies/handbook.pdf',
        'original_name' => 'handbook.pdf',
        'mime_type' => 'application/pdf',
    ]);

    $response = $this
        ->actingAs($staff)
        ->get(route('company-policies.attachments.preview', [$policy, $attachment]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        // The browser must not second-guess the declared type on a file
        // somebody uploaded.
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
});

test('a file the browser cannot render is not served inline', function () {
    Storage::fake('local');
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();

    $policy = CompanyPolicy::factory()->create();
    Storage::disk('local')->put('company-policies/form.docx', 'a form');

    $attachment = CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'file_path' => 'company-policies/form.docx',
        'original_name' => 'form.docx',
        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ]);

    // No inline view exists for it, and serving an arbitrary upload inline
    // from the app's own origin is not worth an empty frame. With no download
    // route either, a Word file is simply not readable by staff -- the admin
    // who uploaded it is the one who can still fetch it.
    $this
        ->actingAs($staff)
        ->get(route('company-policies.attachments.preview', [$policy, $attachment]))
        ->assertNotFound();

    $this
        ->actingAs($admin)
        ->get(route('admin.company-policies.attachments.show', [$policy, $attachment]))
        ->assertOk()
        ->assertDownload('form.docx');
});

test('the reader is told which files it can show in place', function () {
    $staff = User::factory()->staff()->create();
    $policy = CompanyPolicy::factory()->create();

    CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'title' => 'Handbook',
        'mime_type' => 'application/pdf',
    ]);
    CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'title' => 'Signature page',
        'mime_type' => 'image/png',
    ]);
    CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'title' => 'Claim form',
        'mime_type' => 'application/msword',
    ]);

    $this->actingAs($staff)
        ->get(route('company-policies.show', $policy))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('company-policies/Show')
            ->where('policy.attachments.0.preview', 'pdf')
            ->where('policy.attachments.1.preview', 'image')
            ->where('policy.attachments.2.preview', 'none')
            ->etc()
        );
});

test('a draft policy\'s attachment cannot be read in place', function () {
    Storage::fake('local');
    $staff = User::factory()->staff()->create();

    $policy = CompanyPolicy::factory()->draft()->create();
    $attachment = CompanyPolicyAttachment::factory()->for($policy, 'policy')->create();

    $this
        ->actingAs($staff)
        ->get(route('company-policies.attachments.preview', [$policy, $attachment]))
        ->assertNotFound();
});

test('an attachment cannot be reached through another policy', function () {
    Storage::fake('local');
    $staff = User::factory()->staff()->create();

    $policy = CompanyPolicy::factory()->create();
    $other = CompanyPolicy::factory()->create();
    $attachment = CompanyPolicyAttachment::factory()->for($other, 'policy')->create();

    $this
        ->actingAs($staff)
        ->get(route('company-policies.attachments.preview', [$policy, $attachment]))
        ->assertNotFound();

    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.company-policies.attachments.show', [$policy, $attachment]))
        ->assertNotFound();
});

test('admins with the company module manage the handbook', function () {
    $admin = User::factory()->admin()->create();

    CompanyPolicy::factory()->create(['title' => 'Attendance Policy']);

    $this
        ->actingAs($admin)
        ->get(route('admin.company-policies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/company-policies/Index')
            ->has('policies', 1)
            ->where('policies.0.title', 'Attendance Policy')
            ->has('categories')
            ->has('profile')
        );
});

test('an admin without the company module cannot manage the handbook', function () {
    $admin = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.company-policies.index'))
        ->assertForbidden();
});

test('staff cannot reach the admin handbook', function () {
    $staff = User::factory()->staff()->create();

    $this
        ->actingAs($staff)
        ->get(route('admin.company-policies.index'))
        ->assertForbidden();
});

test('an admin can write a policy', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Remote Work Policy',
            'category' => PolicyCategory::Attendance->value,
            'summary' => 'When and how staff may work off site.',
            'body' => '<p>Work from anywhere.</p><script>alert(1)</script>',
            'effective_date' => '2026-01-01',
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.company-policies.edit', 'remote-work-policy'));

    $policy = CompanyPolicy::firstWhere('slug', 'remote-work-policy');

    expect($policy->title)->toBe('Remote Work Policy')
        ->and($policy->category)->toBe(PolicyCategory::Attendance)
        ->and($policy->is_published)->toBeTrue()
        ->and($policy->user_id)->toBe($admin->id)
        ->and($policy->effective_date->toDateString())->toBe('2026-01-01')
        // The editor's markup survives; injected scripts do not.
        ->and($policy->body)->toContain('Work from anywhere.')
        ->and($policy->body)->not->toContain('<script>');
});

test('a new policy joins the end of its category', function () {
    $admin = User::factory()->admin()->create();

    CompanyPolicy::factory()->category(PolicyCategory::Conduct)->create(['sort_order' => 4]);

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Dress Code',
            'category' => PolicyCategory::Conduct->value,
            'body' => '<p>Smart casual.</p>',
            'is_published' => true,
        ]);

    expect(CompanyPolicy::firstWhere('slug', 'dress-code')->sort_order)->toBe(5);
});

test('an admin can edit a policy', function () {
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->create(['title' => 'Old Title']);

    $this
        ->actingAs($admin)
        ->put(route('admin.company-policies.update', $policy), [
            'title' => 'New Title',
            'category' => $policy->category->value,
            'summary' => 'Rewritten.',
            'body' => '<p>Rewritten body.</p>',
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.company-policies.edit', $policy));

    expect($policy->refresh()->title)->toBe('New Title')
        ->and($policy->summary)->toBe('Rewritten.')
        // The URL staff already have keeps working.
        ->and($policy->slug)->toBe($policy->getOriginal('slug'));
});

test('publishing can be flipped from the list', function () {
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->draft()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.toggle', $policy));

    expect($policy->refresh()->is_published)->toBeTrue();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.toggle', $policy));

    expect($policy->refresh()->is_published)->toBeFalse();
});

test('reordering saves the new positions', function () {
    $admin = User::factory()->admin()->create();

    $first = CompanyPolicy::factory()->category(PolicyCategory::Conduct)->create(['sort_order' => 1]);
    $second = CompanyPolicy::factory()->category(PolicyCategory::Conduct)->create(['sort_order' => 2]);

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.reorder'), ['ids' => [$second->id, $first->id]]);

    expect($second->refresh()->sort_order)->toBe(1)
        ->and($first->refresh()->sort_order)->toBe(2);
});

test('only a pdf can be attached to a policy', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->create();

    // Staff read policies in place and cannot download them, so a Word file
    // would be a policy nobody could open.
    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.attachments.store', $policy), [
            'file' => UploadedFile::fake()->create('handbook.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])
        ->assertSessionHasErrors('file');

    // Nor does renaming it get it past: the bytes are checked, not the name.
    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.attachments.store', $policy), [
            'file' => UploadedFile::fake()->create('handbook.pdf', 120, 'text/plain'),
        ])
        ->assertSessionHasErrors('file');

    expect($policy->attachments()->count())->toBe(0);
});

test('a policy written as a document must be a pdf', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Code of Conduct',
            'category' => PolicyCategory::Conduct->value,
            'document' => UploadedFile::fake()->create('conduct.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            'is_published' => true,
        ])
        ->assertSessionHasErrors('document');

    expect(CompanyPolicy::count())->toBe(0);
});

test('an admin can attach and remove a file', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.attachments.store', $policy), [
            'title' => 'Signed handbook',
            'file' => UploadedFile::fake()->create('handbook.pdf', 120, 'application/pdf'),
        ]);

    $attachment = $policy->attachments()->sole();

    expect($attachment->title)->toBe('Signed handbook')
        ->and($attachment->original_name)->toBe('handbook.pdf');
    Storage::disk('local')->assertExists($attachment->file_path);

    $this
        ->actingAs($admin)
        ->delete(route('admin.company-policies.attachments.destroy', [$policy, $attachment]));

    expect($policy->attachments()->count())->toBe(0);
    Storage::disk('local')->assertMissing($attachment->file_path);
});

test('deleting a policy takes its files with it', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->create();

    Storage::disk('local')->put('company-policies/doomed.pdf', 'bytes');
    $attachment = CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'file_path' => 'company-policies/doomed.pdf',
    ]);

    $this
        ->actingAs($admin)
        ->delete(route('admin.company-policies.destroy', $policy))
        ->assertRedirect(route('admin.company-policies.index'));

    expect(CompanyPolicy::count())->toBe(0)
        ->and(CompanyPolicyAttachment::whereKey($attachment->id)->exists())->toBeFalse();
    Storage::disk('local')->assertMissing('company-policies/doomed.pdf');
});

test('an admin can write the mission, vision, and values', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->put(route('admin.company-policies.profile.update'), [
            'mission' => '<p>To serve our clients well.</p>',
            'vision' => '<p>The partner of choice.</p>',
            'core_values' => '<ul><li>Integrity</li></ul>',
        ]);

    $profile = CompanyProfile::current();

    expect($profile->mission)->toBe('<p>To serve our clients well.</p>')
        ->and($profile->core_values)->toContain('Integrity')
        ->and($profile->updated_by)->toBe($admin->id);
});

test('an emptied statement is stored as nothing at all', function () {
    $admin = User::factory()->admin()->create();
    CompanyProfile::current()->update(['mission' => '<p>Old mission.</p>']);

    $this
        ->actingAs($admin)
        ->put(route('admin.company-policies.profile.update'), [
            // What the rich text editor sends when it is cleared.
            'mission' => '<p></p>',
            'vision' => '',
            'core_values' => '',
        ]);

    expect(CompanyProfile::current()->mission)->toBeNull()
        ->and(CompanyProfile::current()->hasContent())->toBeFalse();
});

test('an admin without the company module cannot write policies', function () {
    $admin = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Sneaky Policy',
            'category' => PolicyCategory::General->value,
            'body' => '<p>Nope.</p>',
        ])
        ->assertForbidden();

    expect(CompanyPolicy::count())->toBe(0);
});

/**
 * The list opens a policy in a dialog rather than navigating to it, so the body
 * arrives on request instead of riding along with every policy in the handbook.
 */
test('the list carries no policy bodies until one is asked for', function () {
    $staff = User::factory()->staff()->create();
    CompanyPolicy::factory()->published()->create(['title' => 'Dress Code']);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index'))
        ->assertInertia(fn (Assert $page) => $page->where('policy', null));
});

test('asking for a policy returns its body and its neighbours', function () {
    $staff = User::factory()->staff()->create();
    CompanyPolicy::factory()->published()->create([
        'title' => 'Dress Code',
        'slug' => 'dress-code',
        'body' => '<p>Wear something.</p>',
        'sort_order' => 1,
    ]);
    CompanyPolicy::factory()->published()->create([
        'title' => 'Conduct',
        'slug' => 'conduct',
        'sort_order' => 2,
    ]);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index', ['policy' => 'dress-code']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('policy.policy.title', 'Dress Code')
            ->where('policy.policy.body', '<p>Wear something.</p>')
            ->has('policy.siblings'),
        );
});

test('an unpublished policy cannot be opened from the list', function () {
    $staff = User::factory()->staff()->create();
    CompanyPolicy::factory()->create(['slug' => 'draft-policy', 'is_published' => false]);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index', ['policy' => 'draft-policy']))
        ->assertInertia(fn (Assert $page) => $page->where('policy', null));
});

/*
|--------------------------------------------------------------------------
| Policies that arrive as documents
|--------------------------------------------------------------------------
|
| A company usually has its handbook written already, in Word or signed as a
| PDF. Uploading it is a policy in its own right: the file carries the text
| and the editor is left empty.
|
*/

test('a policy can be the document it was uploaded as', function () {
    Storage::fake('local');
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Code of Conduct',
            'category' => PolicyCategory::Conduct->value,
            'summary' => 'How we behave at work.',
            'document' => UploadedFile::fake()->create('conduct.pdf', 120, 'application/pdf'),
            'document_title' => 'Code of Conduct (signed)',
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.company-policies.edit', 'code-of-conduct'));

    $policy = CompanyPolicy::firstWhere('slug', 'code-of-conduct');
    $attachment = $policy->attachments()->sole();

    expect($policy->body)->toBeNull()
        ->and($policy->hasWrittenBody())->toBeFalse()
        ->and($attachment->title)->toBe('Code of Conduct (signed)')
        ->and($attachment->original_name)->toBe('conduct.pdf');
    Storage::disk('local')->assertExists($attachment->file_path);
});

test('a policy needs either text or a document', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Empty Policy',
            'category' => PolicyCategory::General->value,
            'is_published' => true,
        ])
        ->assertSessionHasErrors('body');

    expect(CompanyPolicy::count())->toBe(0);
});

/**
 * An untouched editor posts its own markup rather than nothing, which would
 * otherwise pass for a written policy.
 */
test('an editor left empty does not count as a written policy', function () {
    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->post(route('admin.company-policies.store'), [
            'title' => 'Empty Policy',
            'category' => PolicyCategory::General->value,
            'body' => '<p></p><p><br></p>',
            'is_published' => true,
        ])
        ->assertSessionHasErrors('body');

    expect(CompanyPolicy::count())->toBe(0);
});

test('the text may be emptied once a document carries the policy', function () {
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->create(['body' => '<p>Typed out once.</p>']);
    CompanyPolicyAttachment::factory()->for($policy, 'policy')->create();

    $this
        ->actingAs($admin)
        ->put(route('admin.company-policies.update', $policy), [
            'title' => $policy->title,
            'category' => $policy->category->value,
            'body' => '<p></p>',
            'is_published' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($policy->refresh()->body)->toBeNull();
});

test('the text cannot be emptied when nothing else says what the policy is', function () {
    $admin = User::factory()->admin()->create();
    $policy = CompanyPolicy::factory()->create(['body' => '<p>The only copy.</p>']);

    $this
        ->actingAs($admin)
        ->put(route('admin.company-policies.update', $policy), [
            'title' => $policy->title,
            'category' => $policy->category->value,
            'body' => '<p></p>',
            'is_published' => true,
        ])
        ->assertSessionHasErrors('body');

    expect($policy->refresh()->body)->toBe('<p>The only copy.</p>');
});

test('staff read a document policy as its file', function () {
    $staff = User::factory()->staff()->create();
    $policy = CompanyPolicy::factory()->create([
        'title' => 'Leave Policy',
        'slug' => 'leave-policy',
        'body' => null,
    ]);
    CompanyPolicyAttachment::factory()->for($policy, 'policy')->create([
        'title' => 'Leave Policy 2026',
    ]);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.show', $policy))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company-policies/Show')
            ->where('policy.body', '')
            ->where('policy.attachments.0.name', 'Leave Policy 2026'));
});

test('a document policy still reads as a line in the handbook list', function () {
    $staff = User::factory()->staff()->create();
    CompanyPolicy::factory()->category(PolicyCategory::Conduct)->create([
        'title' => 'Code of Conduct',
        'slug' => 'code-of-conduct',
        'summary' => 'How we behave at work.',
        'body' => null,
    ]);

    $this
        ->actingAs($staff)
        ->get(route('company-policies.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('groups.0.policies.0.summary', 'How we behave at work.'));
});
