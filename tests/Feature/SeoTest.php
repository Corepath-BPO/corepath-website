<?php

use App\Models\JobPosting;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');
});

test('sitemap.xml lists every public page with correct priority', function () {
    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('application/xml');

    $body = $response->getContent();

    expect($body)
        ->toContain('<?xml version="1.0" encoding="UTF-8"?>')
        ->toContain('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">')
        ->toContain('<loc>https://corepathbpo.com/</loc>')
        ->toContain('<loc>https://corepathbpo.com/about</loc>')
        ->toContain('<loc>https://corepathbpo.com/services</loc>')
        ->toContain('<loc>https://corepathbpo.com/how-it-works</loc>')
        ->toContain('<loc>https://corepathbpo.com/security</loc>')
        ->toContain('<loc>https://corepathbpo.com/offshore-readiness-assessment</loc>')
        ->toContain('<loc>https://corepathbpo.com/offshore-savings-calculator</loc>')
        ->toContain('<loc>https://corepathbpo.com/faq</loc>')
        ->toContain('<loc>https://corepathbpo.com/contact</loc>')
        ->toContain('<priority>1.0</priority>');
});

test('every public page renders Organization and WebSite JSON-LD', function (string $routeName) {
    $body = $this->get(route($routeName))->getContent();

    expect($body)
        ->toContain('"@type":"Organization"')
        ->toContain('"@type":"WebSite"')
        ->toContain('"name":"CorePathBPO.com"')
        ->toContain('"telephone":"+1-281-545-7685"');
})->with(['home', 'about', 'services', 'how-it-works', 'security', 'faq', 'contact']);

/**
 * The homepage hero sells to construction, property management, and
 * home-services companies by name. The crawlable metadata is the only part of
 * that positioning a search engine actually reads, so it has to carry the same
 * three industries the hero does.
 */
test('home page metadata names the industries the hero is written for', function () {
    $body = $this->get(route('home'))->getContent();

    expect($body)
        ->toContain('<title data-inertia>Offshore Teams for Construction &amp; Property Management | CorePathBPO</title>')
        ->toContain('construction, property management, and home-services companies')
        ->toContain('office-based employees working your U.S. business hours');
});

test('services page renders Service schema with offer catalog', function () {
    $body = $this->get(route('services'))->getContent();

    expect($body)
        ->toContain('"@type":"Service"')
        ->toContain('"serviceType":"Business Process Outsourcing"')
        ->toContain('"name":"Construction Support"')
        ->toContain('"name":"Accounting & Finance"')
        ->toContain('"name":"Customer Support & Operations"');
});

/**
 * The offer catalog is what crawlers read as the list of things CorePath sells,
 * so a service left behind here keeps being advertised long after the page
 * stops listing it. The site markets three practice areas; the catalog must say
 * exactly those three and nothing else.
 */
test('the offer catalog advertises only the three practice areas', function () {
    expect(config('seo.services'))->toBe([
        'Construction Support',
        'Accounting & Finance',
        'Customer Support & Operations',
    ]);

    $body = $this->get(route('services'))->getContent();

    foreach (['Property Management Support', 'Leasing Support', 'Administrative Support'] as $retired) {
        expect($body)->not->toContain('"name":"'.$retired.'"');
    }
});

/**
 * Pricing lives on the FAQ page rather than a page of its own: the questions
 * people ask about the rate are the questions they came to the FAQ for.
 */
test('the FAQ page carries the pricing framework and its questions', function () {
    $this
        ->get(route('faq'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Faq')
            ->has('pricing.framework.rows', 5)
            ->where('pricing.framework.rows.0.rate', '$8–$9/hour')
            ->where('pricing.framework.rows.4.level', 'Senior professional')
            ->has('pricing.faqs', 21)
            ->has('industries')
            ->has('engagementTypes', 3)
        );
});

/**
 * Every rate on the page is a range a salesperson has to honour, so the table
 * is pinned rather than left to drift with a copy edit.
 */
test('the published rate ranges are the approved ones', function () {
    expect(collect(config('pricing.framework.rows'))->pluck('rate', 'level')->all())->toBe([
        'Administrative support' => '$8–$9/hour',
        'Coordinator' => '$9–$10/hour',
        'Accounting support' => '$9–$10/hour',
        'Specialized professional' => '$12–$13/hour',
        'Senior professional' => '$13–$15/hour',
    ]);
});

test('faq page renders FAQPage schema with all questions', function () {
    $body = $this->get(route('faq'))->getContent();

    expect($body)
        ->toContain('"@type":"FAQPage"')
        ->toContain('"@type":"Question"')
        ->toContain('Is this outsourcing?');
});

test('contact page renders ContactPage schema', function () {
    $body = $this->get(route('contact'))->getContent();

    expect($body)->toContain('"@type":"ContactPage"');
});

test('GA4 script is not rendered when GA_MEASUREMENT_ID is empty', function () {
    config()->set('analytics.ga_measurement_id', null);

    $body = $this->get(route('home'))->getContent();

    expect($body)
        ->not->toContain('googletagmanager.com/gtag/js')
        ->not->toContain("gtag('config'");
});

/**
 * Configured is not the same as consented: the page only hands the ID to the
 * cookie banner, which loads gtag.js once the visitor allows analytics.
 */
test('GA4 waits for cookie consent when GA_MEASUREMENT_ID is set', function () {
    config()->set('analytics.ga_measurement_id', 'G-TEST123XYZ');

    $body = $this->get(route('home'))->getContent();

    expect($body)
        ->toContain('G-TEST123XYZ')
        ->not->toContain('googletagmanager.com/gtag/js')
        ->not->toContain("gtag('config'");
});

test('Apollo tracker is not rendered when APOLLO_APP_ID is empty', function () {
    config()->set('analytics.apollo_app_id', null);

    $body = $this->get(route('home'))->getContent();

    expect($body)->not->toContain('assets.apollo.io/micro/website-tracker');
});

test('Apollo tracker waits for cookie consent when APOLLO_APP_ID is set', function () {
    config()->set('analytics.apollo_app_id', 'apollo-test-id');

    $body = $this->get(route('home'))->getContent();

    expect($body)
        ->toContain('apollo-test-id')
        ->not->toContain('assets.apollo.io/micro/website-tracker');
});

test('legacy WordPress /about-2 URL is permanently redirected to /about', function () {
    $response = $this->get('/about-2');

    $response->assertStatus(301);
    $response->assertRedirect('/about');
});

test('public/robots.txt exists and references the sitemap', function () {
    $path = public_path('robots.txt');

    expect(file_exists($path))->toBeTrue();

    $contents = file_get_contents($path);

    expect($contents)
        ->toContain('User-agent: *')
        ->toContain('Disallow: /admin')
        ->toContain('Sitemap: https://corepathbpo.com/sitemap.xml');
});

/**
 * The breadcrumb a page displays and the breadcrumb a crawler reads have to be
 * the same trail, so the structured data is generated from config/seo.php and
 * the visible trail is written to match it.
 */
test('a role page carries the breadcrumb trail it displays', function () {
    $body = $this->get(route('roles.construction-estimator'))->getContent();

    expect($body)
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('"position":1,"name":"Home","item":"https://corepathbpo.com/"')
        ->toContain('"position":2,"name":"Services","item":"https://corepathbpo.com/services"')
        ->toContain('"position":3,"name":"Construction Estimator","item":"https://corepathbpo.com/services/construction-estimator"');
});

/**
 * The homepage is the root of every trail and never an item in one.
 */
test('the homepage renders no breadcrumb list', function () {
    expect($this->get(route('home'))->getContent())->not->toContain('BreadcrumbList');
});

/**
 * A commercial page describes the one service it sells. The full offer catalog
 * stays on /services -- repeating it on every page is how a Service block stops
 * saying anything.
 */
test('each industry and role page carries its own Service schema', function (string $routeName, string $serviceName) {
    $body = $this->get(route($routeName))->getContent();

    expect($body)
        ->toContain('"name":"'.$serviceName.'"')
        ->toContain('"provider":{"@id":"https://corepathbpo.com/#organization"}')
        ->not->toContain('"@type":"OfferCatalog"');
})->with([
    ['services.construction', 'Construction Offshore Staffing'],
    ['services.property-management', 'Property Management Offshore Staffing'],
    ['services.home-services', 'Home Services Offshore Staffing'],
    ['services.accounting', 'Accounting Offshore Staffing'],
    ['roles.construction-estimator', 'Offshore Construction Estimator Staffing'],
    ['roles.offshore-cad-drafting', 'Offshore CAD Drafting Staffing'],
    ['roles.offshore-bookkeeper', 'Offshore Bookkeeping Staffing'],
    ['roles.executive-assistant', 'Offshore Executive Assistant Staffing'],
]);

/**
 * A lastmod that moves every day tells a crawler the whole site changed every
 * day, and stops being read. The static pages report the date the content was
 * last revised instead.
 */
test('sitemap entries report a fixed lastmod, not today', function () {
    config()->set('seo.defaults.content_updated_at', '2026-01-15');

    $body = $this->get('/sitemap.xml')->getContent();

    expect($body)
        ->toContain('<lastmod>2026-01-15</lastmod>')
        ->not->toContain('<lastmod>'.now()->toDateString().'</lastmod>');
});

test('the pricing page renders the rate table and is listed in the sitemap', function () {
    $this
        ->get(route('pricing'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/Pricing')
            ->has('pricing.framework.rows', 5)
            ->has('pricing.page.includes.groups', 3)
            ->has('industries')
            ->has('engagementTypes', 3)
            // The seventeen pricing questions belong to /faq and are not
            // shipped to this page as well.
            ->missing('pricing.faqs')
        );

    expect($this->get('/sitemap.xml')->getContent())
        ->toContain('<loc>https://corepathbpo.com/pricing</loc>');
});

test('the pricing page declares its own canonical and breadcrumb', function () {
    $body = $this->get(route('pricing'))->getContent();

    expect($body)
        ->toContain('rel="canonical" href="https://corepathbpo.com/pricing"')
        ->toContain('"position":2,"name":"Pricing","item":"https://corepathbpo.com/pricing"')
        // The FAQ page owns the pricing Q&A; the same questions must not be
        // published as FAQ schema on a second page.
        ->not->toContain('"@type":"FAQPage"');
});

/**
 * A case study is a claim about a real client. Until one is published the page
 * has nothing to say, and a thin page in the index is worse than no page.
 */
test('case studies answer 404 and stay out of the sitemap while none are published', function () {
    expect(config('case-studies.entries'))->toBe([]);

    $this->get(route('case-studies'))->assertNotFound();

    expect($this->get('/sitemap.xml')->getContent())
        ->not->toContain('<loc>https://corepathbpo.com/case-studies</loc>');
});

test('a configured case study publishes the page and the sitemap entry', function () {
    config()->set('case-studies.entries', [[
        'slug' => 'regional-property-manager',
        'client' => 'Regional property management company',
        'industry' => 'Property Management',
        'headline' => 'A U.S.-hours coordination desk',
        'summary' => 'What the team took on.',
        'challenge' => ['Paragraph.'],
        'approach' => ['Paragraph.'],
        'outcomes' => [['label' => 'Same-day work orders', 'value' => 'Consistent']],
        'quote' => null,
    ]]);

    $this
        ->get(route('case-studies'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/CaseStudies')
            ->has('entries', 1)
            ->where('entries.0.slug', 'regional-property-manager')
        );

    expect($this->get('/sitemap.xml')->getContent())
        ->toContain('<loc>https://corepathbpo.com/case-studies</loc>');
});

test('an open job posting is listed in the sitemap and describes itself', function () {
    $posting = JobPosting::factory()->create([
        'title' => 'Work Order Coordinator',
        'slug' => 'work-order-coordinator-manila',
        'description' => '<p>Coordinate maintenance requests for a U.S. property manager.</p>',
    ]);

    expect($this->get('/sitemap.xml')->getContent())
        ->toContain('<loc>https://corepathbpo.com/careers/work-order-coordinator-manila</loc>')
        ->toContain('<loc>https://corepathbpo.com/careers</loc>');

    $body = $this->get(route('careers.show', $posting))->getContent();

    expect($body)
        ->toContain('<title data-inertia>Work Order Coordinator | Careers at CorePathBPO</title>')
        ->toContain('rel="canonical" href="https://corepathbpo.com/careers/work-order-coordinator-manila"')
        ->toContain('"position":3,"name":"Work Order Coordinator"');
});

/**
 * The application wizard is the form behind a posting, not a page worth
 * finding in a search result.
 */
test('the job application form is noindexed and kept out of the sitemap', function () {
    $posting = JobPosting::factory()->create();

    $body = $this->get(route('careers.apply.form', $posting))->getContent();

    expect($body)->toContain('name="robots" content="noindex,follow"');

    expect($this->get('/sitemap.xml')->getContent())
        ->not->toContain('/apply');
});

test('robots.txt keeps tracking-parameter copies out of the crawl', function () {
    $contents = file_get_contents(public_path('robots.txt'));

    expect($contents)
        ->toContain('Disallow: /*?utm_')
        ->toContain('Disallow: /*?gclid=');
});

/**
 * sameAs is how a search engine decides which accounts speak for the brand, so
 * it has to name the profiles the site itself links to.
 */
test('the organization schema names the verified social profiles', function () {
    $body = $this->get(route('home'))->getContent();

    expect($body)
        ->toContain('"alternateName":"CorePathBPO"')
        ->toContain('linkedin.com/company/corepathbpo-com-corp/');
});

/**
 * HeroHeadline colours the highlighted phrase only when it occurs in the
 * headline, and falls back to plain text without complaining otherwise -- so a
 * phrase edited on one line and not the other just quietly turns the green
 * word off.
 */
test('every hero highlight is a phrase its own headline contains', function () {
    $heroes = [
        'how-it-works' => config('how-it-works.hero'),
        'pricing' => config('pricing.page.hero'),
        'case-studies' => config('case-studies.page'),
    ];

    foreach ($heroes as $page => $hero) {
        expect($hero['highlight'])->not->toBeEmpty("{$page} has no highlighted phrase");
        expect($hero['headline'])->toContain($hero['highlight']);
    }
});
