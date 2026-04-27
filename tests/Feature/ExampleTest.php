<?php

use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('canRegister', Features::enabled(Features::registration()))
            ->has('testimonials')
        );
});

test('public marketing pages return successful responses', function (string $routeName, string $component) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    'about' => ['about', 'public/About'],
    'services' => ['services', 'public/Services'],
    'how it works' => ['how-it-works', 'public/HowItWorks'],
    'faq' => ['faq', 'public/Faq'],
    'contact' => ['contact', 'public/Contact'],
]);
