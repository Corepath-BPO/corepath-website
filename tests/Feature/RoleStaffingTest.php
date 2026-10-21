<?php

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Enums\EngagementType;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('every role has a landing page of its own', function (string $routeName, string $label) {
    $this
        ->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/RoleStaffing')
            ->where('role.label', $label)
            ->has('role.hero.headline')
            ->has('role.problem.points')
            ->has('role.responsibilities.items')
            ->has('role.qualifications.items')
            ->has('role.systems.items')
            ->has('role.kpis.items')
            ->has('role.reporting.points')
            ->has('shared.process.steps', 5)
            ->has('shared.faq.items', 8)
            ->has('related', 2)
        );
})->with([
    'estimator' => ['roles.construction-estimator', 'Construction Estimator'],
    'project coordinator' => ['roles.project-coordinator', 'Project Coordinator'],
    'cad drafter' => ['roles.offshore-cad-drafting', 'CAD Drafter'],
    'work order coordinator' => ['roles.work-order-coordinator', 'Work Order Coordinator'],
    'bookkeeper' => ['roles.offshore-bookkeeper', 'Bookkeeper'],
    'senior accountant' => ['roles.senior-accountant', 'Senior Accountant'],
    'executive assistant' => ['roles.executive-assistant', 'Executive Assistant'],
]);

/**
 * Six pages that differ only in the job title rank as duplicates and convert
 * nobody, so the content that makes each distinct is pinned here.
 */
test('no two roles share their pain points, responsibilities, or KPIs', function (string $section) {
    $seen = [];

    foreach (config('roles.pages') as $slug => $role) {
        $items = $section === 'problem' ? $role['problem']['points'] : $role[$section]['items'];
        $fingerprint = implode('|', $items);

        expect($seen)->not->toContain($fingerprint);

        $seen[] = $fingerprint;
    }
})->with(['problem', 'responsibilities', 'qualifications', 'systems', 'kpis']);

test('only the roles whose work needs a licensed sign-off carry the note', function () {
    $withNote = collect(config('roles.pages'))
        ->filter(fn (array $role): bool => $role['compliance_note'] !== null)
        ->keys()
        ->sort()
        ->values();

    expect($withNote->all())->toBe(['offshore-cad-drafting', 'senior-accountant']);
    expect(config('roles.pages.senior-accountant.compliance_note'))
        ->toContain('licensed CPA');
    expect(config('roles.pages.offshore-cad-drafting.compliance_note'))
        ->toContain('appropriately licensed professionals');
});

test('the CAD drafting page lists the drafting titles it staffs', function () {
    $this
        ->get('/services/offshore-cad-drafting')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('role.titles.items.0', 'AutoCAD Drafter')
            ->has('role.titles.items', 7)
            ->where('role.cta.button', 'Hire an Offshore CAD Drafter'));
});

/**
 * Every role page has to hand a visitor somewhere else to go, and every one of
 * those destinations has to exist.
 */
test('every related role a page links to is a real page', function () {
    foreach (config('roles.pages') as $slug => $role) {
        expect($role['related'])->toHaveCount(2);

        foreach ($role['related'] as $related) {
            expect($related)->not->toBe($slug);
            expect(config("roles.pages.{$related}"))->not->toBeNull();
            $this->get('/services/'.$related)->assertOk();
        }
    }
});

test('a role page preselects its own position and industry in the form', function () {
    $this
        ->get(route('roles.senior-accountant'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('role.label', 'Senior Accountant')
            ->where('role.consultation_industry', ConsultationIndustry::AccountingAndFinance->value)
        );
});

test('the services page lists every role', function () {
    $this
        ->get(route('services'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Services')
            ->has('roles', 7)
            ->where('roles.0.label', 'Construction Estimator')
            ->has('closing.heading')
        );
});

test('a role enquiry becomes a lead with the position attached', function () {
    Mail::fake();
    Storage::fake('local');

    $this
        ->from(route('roles.construction-estimator'))
        ->post(route('role-staffing.store'), [
            'first_name' => 'Ray',
            'last_name' => 'Okafor',
            'email' => 'ray@summitbuild.com',
            'company' => 'Summit Build',
            'industry' => 'construction',
            'position_wanted' => 'Construction Estimator',
            'headcount_wanted' => 1,
            'years_experience' => 5,
            'required_systems' => 'Bluebeam, PlanSwift',
            'budget_note' => '$12 per hour',
            'attachment' => UploadedFile::fake()->create('estimator-jd.pdf', 90, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('roles.construction-estimator'));

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::RoleStaffing)
        ->and($lead->name)->toBe('Ray Okafor')
        ->and($lead->position_wanted)->toBe('Construction Estimator')
        ->and($lead->years_experience)->toBe(5)
        ->and($lead->budget_note)->toBe('$12 per hour')
        ->and($lead->attachment_name)->toBe('estimator-jd.pdf');

    Storage::disk('local')->assertExists($lead->attachment_path);
    Mail::assertSent(NewConsultationMail::class);
});

/**
 * The longest form on the site, and deliberately the least demanding: a
 * visitor on a role page has already told us most of what matters.
 */
test('a role enquiry asks for six answers and no more', function () {
    $this
        ->from(route('roles.executive-assistant'))
        ->post(route('role-staffing.store'), ['email' => 'not-an-email'])
        ->assertSessionHasErrors([
            'first_name',
            'last_name',
            'email',
            'company',
            'industry',
            'position_wanted',
        ])
        ->assertSessionDoesntHaveErrors([
            'phone',
            'required_skills',
            'required_systems',
            'budget_note',
            'message',
        ]);

    expect(Consultation::count())->toBe(0);
});

test('the role pages are listed in the sitemap', function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');

    $body = $this->get('/sitemap.xml')->getContent();

    foreach (config('roles.pages') as $role) {
        expect($body)->toContain('<loc>https://corepathbpo.com/services/'.$role['slug'].'</loc>');
    }
});

/**
 * The pricing estimate form on the FAQ page posts here too. Whether the role
 * is full or part time changes the quote, so it is asked and stored.
 */
test('an estimate request records whether the role is full or part time', function () {
    Mail::fake();

    $this
        ->from(route('faq'))
        ->post(route('role-staffing.store'), [
            'first_name' => 'Ray',
            'last_name' => 'Okafor',
            'email' => 'ray@summitbuild.com',
            'company' => 'Summit Build',
            'industry' => 'construction',
            'position_wanted' => 'Construction Estimator',
            'engagement_type' => 'part_time',
        ])
        ->assertSessionHasNoErrors();

    expect(Consultation::sole()->engagement_type)
        ->toBe(EngagementType::PartTime);
});

test('an engagement type we do not offer is refused', function () {
    $this
        ->from(route('faq'))
        ->post(route('role-staffing.store'), [
            'first_name' => 'Ray',
            'last_name' => 'Okafor',
            'email' => 'ray@summitbuild.com',
            'company' => 'Summit Build',
            'industry' => 'construction',
            'position_wanted' => 'Construction Estimator',
            'engagement_type' => 'weekends_only',
        ])
        ->assertSessionHasErrors('engagement_type');
});

test('every role hero names the word printed in the brand green', function () {
    foreach (config('roles.pages') as $slug => $role) {
        expect($role['hero']['highlight'])->not->toBeEmpty();
        expect($role['hero']['headline'])->toContain($role['hero']['highlight']);
    }
});
