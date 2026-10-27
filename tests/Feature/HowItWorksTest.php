<?php

use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    config()->set('seo.defaults.site_url', 'https://corepathbpo.com');
});

test('the page renders the six-step process and the enquiry options', function () {
    $this
        ->get(route('how-it-works'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/HowItWorks')
            ->has('content.steps', 6)
            ->has('content.timeline.rows', 6)
            ->has('content.risk_controls.cards', 6)
            ->has('content.ramp_up.phases', 3)
            ->has('content.faqs', 12)
            ->where('content.steps.0.stage', 'Discovery and staffing assessment')
            ->where('content.steps.5.stage', 'Integration and ongoing support')
            ->has('industries')
            ->has('engagementTypes', 3)
        );
});

/**
 * The timeline is a set of estimates a salesperson has to be able to stand
 * behind, so it is pinned rather than left to drift with a copy edit -- and
 * the disclaimer that qualifies it has to stay on the page with it.
 */
test('the published timing estimates are the approved ones', function () {
    expect(collect(config('how-it-works.timeline.rows'))->pluck('timing', 'stage')->all())->toBe([
        'Discovery and staffing assessment' => '1–2 business days',
        'Role design and approval' => '1–3 business days',
        'Recruitment and screening' => 'Approximately 1–3 weeks',
        'Client interviews and selection' => 'Approximately 2–5 business days',
        'Employment setup and onboarding' => 'Approximately 3–10 business days',
        'Integration and ongoing support' => 'Begins on the employee’s start date',
    ]);

    expect(config('how-it-works.timeline.disclaimer'))
        ->toContain('estimates, not guarantees');
});

test('the page metadata targets how offshore staffing works', function () {
    $body = $this->get(route('how-it-works'))->getContent();

    expect($body)
        ->toContain('<title data-inertia>How Offshore Staffing Works | CorePathBPO</title>')
        ->toContain('recruits candidates, coordinates interviews')
        ->toContain('rel="canonical" href="https://corepathbpo.com/how-it-works"')
        ->toContain('"position":2,"name":"How It Works"');
});

/**
 * Each page publishes its own questions. Publishing the same FAQ block twice
 * is what gets rich results withdrawn, so the process questions must appear
 * here and the pricing questions must not.
 */
test('the process questions are published as FAQ schema on this page alone', function () {
    $body = $this->get(route('how-it-works'))->getContent();

    expect($body)
        ->toContain('"@type":"FAQPage"')
        ->toContain('How long does it take to hire an offshore employee?')
        ->not->toContain('Is this outsourcing?');

    expect($this->get(route('faq'))->getContent())
        ->toContain('Is this outsourcing?')
        ->not->toContain('How long does it take to hire an offshore employee?');
});
