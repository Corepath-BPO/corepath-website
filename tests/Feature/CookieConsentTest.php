<?php

use Inertia\Testing\AssertableInertia;

test('the cookie policy page renders for a signed-out visitor', function () {
    $this
        ->get(route('cookie-policy'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/CookiePolicy')
        );
});

test('the cookie policy page has its own title and is listed in the sitemap', function () {
    expect($this->get(route('cookie-policy'))->getContent())
        ->toContain('<title data-inertia>Cookie Policy | CorePathBPO</title>');

    expect($this->get('/sitemap.xml')->getContent())
        ->toContain('/cookie-policy');
});
