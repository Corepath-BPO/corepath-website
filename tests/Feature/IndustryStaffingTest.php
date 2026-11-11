<?php

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('each industry has a landing page of its own', function (string $routeName, string $label) {
    $this
        ->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/IndustryStaffing')
            ->where('industry.label', $label)
            ->has('industry.hero.headline')
            ->has('industry.pain.points')
            ->has('industry.roles.groups')
            ->has('industry.workflows.items')
            ->has('industry.systems.items')
            ->has('industry.kpis.items')
            ->has('industry.teams.tiers', 3)
            ->has('shared.process.steps', 5)
            ->has('shared.faq.items', 10)
            ->has('industryOptions')
        );
})->with([
    'property management' => ['services.property-management', 'Property Management'],
    'construction' => ['services.construction', 'Construction'],
    'home services' => ['services.home-services', 'Home Services'],
]);

/**
 * The page's own vertical is preselected in its form, so a visitor never has
 * to tell us what they already told us by choosing the page.
 */
test('a page preselects its own industry in the enquiry form', function () {
    $this
        ->get(route('services.construction'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('industry.consultation_industry', ConsultationIndustry::Construction->value)
        );
});

test('every page links to the other verticals', function () {
    $this
        ->get(route('services.home-services'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('related', 3)
            ->where('related.0.label', 'Property Management')
            ->where('related.1.label', 'Construction')
            ->where('related.2.label', 'Accounting')
        );
});

/**
 * The accounting page was written to its own brief: its own process and FAQ
 * replace the shared ones, and the sections it was not given are left out
 * rather than rendered empty.
 */
test('the accounting page carries its own sections in place of the shared ones', function () {
    $this
        ->get(route('services.accounting'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/IndustryStaffing')
            ->where('industry.label', 'Accounting')
            ->where('industry.consultation_industry', ConsultationIndustry::AccountingAndFinance->value)
            ->where('industry.roles.layout', 'cards')
            ->has('industry.roles.groups', 6)
            ->has('industry.reasons.items', 3)
            ->has('industry.concerns.items', 7)
            ->where('industry.pricing.rate', '$9–$10')
            ->has('industry.process.steps', 5)
            ->has('industry.faq.items', 6)
            ->missing('industry.workflows')
            ->missing('industry.systems')
            ->missing('industry.kpis')
            ->missing('industry.teams')
            ->missing('industry.case_study')
        );
});

/**
 * The card quotes a monthly figure, so it must agree with the hourly range it
 * sits beside: 40 hours a week, 52 weeks, over 12 months.
 */
test('the accounting pricing card agrees with its hourly rate and the pricing page', function () {
    $pricing = config('industries.pages.accounting.pricing');
    $monthly = fn (int $hourly): string => '$'.number_format($hourly * 40 * 52 / 12);

    expect($pricing['monthly'])->toBe($monthly(9).'–'.$monthly(10))
        ->and(collect(config('pricing.framework.rows'))->firstWhere('level', 'Accounting support')['rate'])
        ->toBe($pricing['rate'].'/hour');
});

/**
 * Every page ships the same disclaimer, and it has to name the right industry
 * on each -- the first draft said "property management companies" on all three.
 */
test('the software disclaimer names the industry it appears on', function (string $key, string $industry) {
    expect(config("industries.pages.{$key}.systems.disclaimer"))
        ->toContain($industry)
        ->toContain('not affiliated with or endorsed by these providers');
})->with([
    'property management' => ['property-management', 'property management companies'],
    'construction' => ['construction', 'construction companies'],
    'home services' => ['home-services', 'home-service companies'],
]);

test('a staffing enquiry becomes a lead with its vertical attached', function () {
    Mail::fake();

    $this
        ->from(route('services.property-management'))
        ->post(route('industry-staffing.store'), [
            'first_name' => 'Alicia',
            'last_name' => 'Moreno',
            'email' => 'alicia@coastalpm.com',
            'phone' => '+1 (555) 222-3344',
            'company' => 'Coastal Property Group',
            'company_website' => 'coastalpm.com',
            'industry' => 'property_management',
            'position_wanted' => 'Leasing Coordinator',
            'headcount_wanted' => 2,
            'required_systems' => 'AppFolio, Property Meld',
            'preferred_schedule' => '8am–5pm CST',
            'target_start_date' => '2026-10-15',
            'message' => 'Applications and renewals are backing up.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('services.property-management'));

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::IndustryStaffing)
        ->and($lead->name)->toBe('Alicia Moreno')
        ->and($lead->industry)->toBe(ConsultationIndustry::PropertyManagement)
        ->and($lead->position_wanted)->toBe('Leasing Coordinator')
        ->and($lead->headcount_wanted)->toBe(2)
        ->and($lead->required_systems)->toBe('AppFolio, Property Meld')
        ->and($lead->preferred_schedule)->toBe('8am–5pm CST')
        ->and($lead->target_start_date?->toDateString())->toBe('2026-10-15');

    Mail::assertSent(NewConsultationMail::class);
});

test('a staffing enquiry needs a name, a work email, a company, an industry and a role', function () {
    $this
        ->from(route('services.construction'))
        ->post(route('industry-staffing.store'), ['email' => 'not-an-email'])
        ->assertSessionHasErrors([
            'first_name',
            'last_name',
            'email',
            'company',
            'industry',
            'position_wanted',
        ]);

    expect(Consultation::count())->toBe(0);
});

test('staffing enquiries are throttled like every other public form', function () {
    Mail::fake();

    $payload = [
        'first_name' => 'Alicia',
        'last_name' => 'Moreno',
        'email' => 'alicia@coastalpm.com',
        'company' => 'Coastal Property Group',
        'industry' => 'property_management',
        'position_wanted' => 'Leasing Coordinator',
    ];

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this
            ->withServerVariables(['REMOTE_ADDR' => '10.40.50.60'])
            ->from(route('services.property-management'))
            ->post(route('industry-staffing.store'), $payload)
            ->assertRedirect(route('services.property-management'));
    }

    $this
        ->withServerVariables(['REMOTE_ADDR' => '10.40.50.60'])
        ->from(route('services.property-management'))
        ->post(route('industry-staffing.store'), $payload)
        ->assertStatus(429);

    expect(Consultation::count())->toBe(3);
});

test('the industry pages are listed in the sitemap', function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');

    $body = $this->get('/sitemap.xml')->getContent();

    expect($body)
        ->toContain('<loc>https://corepathbpo.com/services/property-management-offshore-staffing</loc>')
        ->toContain('<loc>https://corepathbpo.com/services/construction-offshore-staffing</loc>')
        ->toContain('<loc>https://corepathbpo.com/services/home-services-offshore-staffing</loc>')
        ->toContain('<loc>https://corepathbpo.com/services/accounting-offshore-staffing</loc>');
});

test('the services page offers every industry', function () {
    $this->get(route('services'))->assertOk();

    foreach (config('industries.pages') as $page) {
        $this->get('/services/'.$page['slug'])->assertOk();
    }
});

test('every industry hero names the word printed in the brand green', function () {
    foreach (config('industries.pages') as $slug => $page) {
        expect($page['hero']['highlight'])->not->toBeEmpty();
        // A highlight that is not in the headline colours nothing.
        expect($page['hero']['headline'])->toContain($page['hero']['highlight']);
    }
});

test('the construction page carries its CAD and drafting section', function () {
    $this
        ->get(route('services.construction'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('industry.specialty.heading', 'Offshore CAD & Drafting Support')
            ->where('industry.specialty.cta.button', 'Hire an Offshore CAD Drafter')
            ->has('industry.specialty.roles', 7)
            ->where('industry.specialty.cta.learn_more.href', '/services/offshore-cad-drafting')
            ->has('industry.roles.groups', 3)
            ->where('industry.roles.groups.2.title', 'CAD & Drafting Support')
        );
});

test('only construction has a specialty section', function () {
    $this
        ->get(route('services.property-management'))
        ->assertInertia(fn (Assert $page) => $page->missing('industry.specialty'));
});

test('each construction category links to a page that exists', function () {
    foreach (config('industries.pages.construction.roles.groups') as $group) {
        $this->get($group['href'])->assertOk();
    }
});
