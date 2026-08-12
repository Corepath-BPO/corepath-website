<?php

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
})->with(['home', 'about', 'services', 'how-it-works', 'faq', 'contact']);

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

test('GA4 script is rendered when GA_MEASUREMENT_ID is set', function () {
    config()->set('analytics.ga_measurement_id', 'G-TEST123XYZ');

    $body = $this->get(route('home'))->getContent();

    expect($body)
        ->toContain('https://www.googletagmanager.com/gtag/js?id=G-TEST123XYZ')
        ->toContain("gtag('config', 'G-TEST123XYZ')");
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
