<?php

use App\Enums\ConsultationRequestType;
use App\Mail\ArticleChecklistMail;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\Employee;
use App\Models\Position;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');
});

/**
 * One published case study, so the parts of the site that stay hidden while
 * config/case-studies.php is empty can be exercised.
 */
function publishCaseStudy(string $slug = 'regional-property-manager'): void
{
    config()->set('case-studies.entries', [[
        'slug' => $slug,
        'client' => 'Regional property management company',
        'industry' => 'Property Management',
        'headline' => 'Four coordinators, one U.S.-hours desk',
        'summary' => 'One sentence for the card.',
    ]]);
}

test('a long article is split so an offer can sit in the middle of it', function () {
    $post = Post::factory()->longBody()->create();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.body_before', fn (string $before): bool => $before !== '')
            ->where('post.body_after', fn (string $after): bool => $after !== '')
        );
});

/**
 * An article too short to break comes back whole. The page reads the empty
 * second half as "render this as one piece", so no offer is wedged into three
 * paragraphs.
 */
test('a short article keeps its body in one piece', function () {
    $post = Post::factory()->create([
        'body' => '<p>One.</p><p>Two.</p><p>Three.</p>',
    ]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.body_before', '<p>One.</p><p>Two.</p><p>Three.</p>')
            ->where('post.body_after', '')
        );
});

test('an article carries the service pages its editor chose, in that order', function () {
    $post = Post::factory()->create([
        'service_links' => ['roles.senior-accountant', 'services.construction'],
    ]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceLinks', 2)
            ->where('serviceLinks.0.route', 'roles.senior-accountant')
            ->where('serviceLinks.0.label', 'Senior Accountant')
            ->where('serviceLinks.0.url', '/services/senior-accountant')
            ->where('serviceLinks.1.route', 'services.construction')
        );
});

/**
 * A page removed from config/seo.php must not survive as a broken link inside
 * an article nobody has reopened since.
 */
test('a service link to a page that no longer exists is dropped', function () {
    $post = Post::factory()->create([
        'service_links' => ['roles.senior-accountant', 'roles.retired-role'],
    ]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceLinks', 1)
            ->where('serviceLinks.0.route', 'roles.senior-accountant')
        );
});

test('a case study link stays hidden until the case study is published', function () {
    $post = Post::factory()->create(['case_study_slug' => 'regional-property-manager']);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('caseStudy', null));

    publishCaseStudy();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('caseStudy.headline', 'Four coordinators, one U.S.-hours desk')
            ->where('caseStudy.url', '/case-studies#regional-property-manager')
        );
});

test('an article offers the checklist its editor attached', function () {
    $post = Post::factory()->converting()->create();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('checklist.key', 'offshore-readiness')
            ->where('checklist.title', config('blog.checklists.offshore-readiness.title'))
            // No PDF has been published, and the offer runs anyway -- the
            // email is what covers the missing file.
            ->where('checklist.available', false)
        );
});

test('an article with no checklist offers none', function () {
    $post = Post::factory()->create();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('checklist', null));
});

test('the byline box carries the author title and bio they wrote', function () {
    $author = User::factory()->admin()->create([
        'name' => 'Dana Reyes',
        'author_title' => 'Head of Client Operations',
        'author_bio' => 'Dana has set up offshore desks for construction firms since 2019.',
    ]);
    $post = Post::factory()->create(['user_id' => $author->id, 'author_name' => null]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('author.name', 'Dana Reyes')
            ->where('author.title', 'Head of Client Operations')
            ->where('author.bio', 'Dana has set up offshore desks for construction firms since 2019.')
        );
});

/**
 * Nearly every author is an employee whose job title is already on record, so
 * the field is only there for the ones who want to say something else.
 */
test('an author with no title of their own falls back to their position', function () {
    $author = User::factory()->create(['author_title' => null, 'author_bio' => 'A short bio.']);
    Employee::factory()->create([
        'user_id' => $author->id,
        'position_id' => Position::factory()->create(['title' => 'Operations Manager']),
    ]);
    $post = Post::factory()->create(['user_id' => $author->id, 'author_name' => null]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('author.title', 'Operations Manager'));
});

test('an author with nothing to say gets no byline box', function () {
    $author = User::factory()->admin()->create(['author_title' => null, 'author_bio' => null]);
    $post = Post::factory()->create(['user_id' => $author->id, 'author_name' => null]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('author', null));
});

test('a guest byline gets no byline box, having no account behind it', function () {
    $post = Post::factory()->guestAuthored()->create();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('author', null));
});

/**
 * Any save touches updated_at. Only a revision a day or more after publication
 * is worth telling a reader about.
 */
test('the updated date shows only once the article has been revised', function () {
    $post = Post::factory()->create(['published_at' => now()->subMonth()]);

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('post.updated_at', null));

    $this->travelTo(now()->addWeek());
    $post->touch();

    $this
        ->get(route('blog.show', $post))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('post.updated_at', $post->fresh()->updated_at->toFormattedDateString())
        );
});

test('a checklist request is stored as a lead against the article and emailed', function () {
    Mail::fake();

    $post = Post::factory()->converting()->create(['title' => 'Offshore readiness']);

    $this
        ->from(route('blog.show', $post))
        ->post(route('blog.checklist', $post), [
            'first_name' => 'Dana',
            'last_name' => 'Reyes',
            'email' => 'dana@acme.com',
            'company' => 'Acme Roofing',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('blog.show', $post));

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::ArticleChecklist)
        ->and($lead->name)->toBe('Dana Reyes')
        ->and($lead->company)->toBe('Acme Roofing')
        // Which article earned the lead is the whole point of the placement.
        ->and($lead->message)->toContain('Offshore readiness');

    Mail::assertSent(NewConsultationMail::class);
    Mail::assertQueued(
        ArticleChecklistMail::class,
        fn (ArticleChecklistMail $mail): bool => $mail->hasTo('dana@acme.com'),
    );
});

test('the checklist form refuses an article that is not offering one', function () {
    Mail::fake();

    $post = Post::factory()->create(['checklist_key' => null]);

    $this
        ->post(route('blog.checklist', $post), [
            'first_name' => 'Dana',
            'last_name' => 'Reyes',
            'email' => 'dana@acme.com',
        ])
        ->assertNotFound();

    expect(Consultation::count())->toBe(0);
});

test('the checklist form refuses an article the public cannot read', function () {
    $post = Post::factory()->converting()->draft()->create();

    $this
        ->post(route('blog.checklist', $post), [
            'first_name' => 'Dana',
            'last_name' => 'Reyes',
            'email' => 'dana@acme.com',
        ])
        ->assertNotFound();

    expect(Consultation::count())->toBe(0);
});

test('the checklist form requires a name and an email', function () {
    $post = Post::factory()->converting()->create();

    $this
        ->from(route('blog.show', $post))
        ->post(route('blog.checklist', $post), [])
        ->assertSessionHasErrors(['first_name', 'last_name', 'email']);

    expect(Consultation::count())->toBe(0);
});

test('an editor saves the pages, case study, and checklist an article points at', function () {
    publishCaseStudy();

    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('admin.posts.edit', $post))
        ->put(route('admin.posts.update', $post), [
            'title' => $post->title,
            'body' => $post->body,
            'status' => 'published',
            'service_links' => ['roles.offshore-bookkeeper', 'services.construction'],
            'case_study_slug' => 'regional-property-manager',
            'checklist_key' => 'offshore-readiness',
        ])
        ->assertSessionHasNoErrors();

    $post->refresh();

    expect($post->service_links)->toBe(['roles.offshore-bookkeeper', 'services.construction'])
        ->and($post->case_study_slug)->toBe('regional-property-manager')
        ->and($post->checklist_key)->toBe('offshore-readiness');
});

test('clearing the choices empties the columns rather than leaving them set', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->converting()->create(['case_study_slug' => 'anything']);

    $this
        ->actingAs($admin)
        ->from(route('admin.posts.edit', $post))
        ->put(route('admin.posts.update', $post), [
            'title' => $post->title,
            'body' => $post->body,
            'status' => 'published',
            'service_links' => [],
            'case_study_slug' => '',
            'checklist_key' => '',
        ])
        ->assertSessionHasNoErrors();

    $post->refresh();

    expect($post->service_links)->toBeNull()
        ->and($post->case_study_slug)->toBeNull()
        ->and($post->checklist_key)->toBeNull();
});

test('an editor cannot save a link to a page or offer that does not exist', function () {
    $admin = User::factory()->admin()->create();
    $post = Post::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('admin.posts.edit', $post))
        ->put(route('admin.posts.update', $post), [
            'title' => $post->title,
            'body' => $post->body,
            'status' => 'published',
            'service_links' => ['admin.posts.index'],
            // Nothing is published, so no slug is valid.
            'case_study_slug' => 'regional-property-manager',
            'checklist_key' => 'no-such-checklist',
        ])
        ->assertSessionHasErrors(['service_links.0', 'case_study_slug', 'checklist_key']);
});

test('the post editor is offered only pages and offers that exist', function () {
    publishCaseStudy();

    $admin = User::factory()->admin()->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.posts.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('serviceLinkOptions', 10)
            ->has('caseStudyOptions', 1)
            ->has('checklistOptions', count(config('blog.checklists')))
        );
});
