<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

beforeEach(fn () => withoutInertiaPageCheck());

test('a missing page renders the branded error page', function () {
    $this->get('/no-such-page')
        ->assertNotFound()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Error')
            ->where('status', 404)
            ->where('title', 'We could not find that page')
        );
});

test('a forbidden page renders the branded error page', function () {
    Route::middleware('web')->get('/__forbidden', fn () => abort(403));

    $this->get('/__forbidden')
        ->assertForbidden()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Error')
            ->where('status', 403)
        );
});

test('a server error renders the branded error page when debug is off', function () {
    config()->set('app.debug', false);
    Route::middleware('web')->get('/__boom', fn () => abort(500));

    $this->get('/__boom')
        ->assertStatus(500)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Error')
            ->where('status', 500)
        );
});

test('a server error keeps the stack trace while debugging', function () {
    config()->set('app.debug', true);
    Route::middleware('web')->get('/__boom', fn () => abort(500));

    // The friendly page would hide the one thing a developer needs.
    $response = $this->get('/__boom');

    expect($response->getStatusCode())->toBe(500)
        ->and($response->getContent())->not->toContain('"component":"Error"');
});

test('the error page carries no shared data', function () {
    // Shared props query the database. If a 500 is caused by the database
    // being unreachable, loading them here would throw on the way to
    // explaining the error, leaving the blank page this exists to replace.
    $this->get('/no-such-page')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Error')
            ->missing('auth')
            ->missing('announcementFeed')
            ->missing('hrApprovals')
        );
});

test('an unlisted status is left to Laravel', function () {
    config()->set('app.debug', false);
    Route::middleware('web')->get('/__teapot', fn () => abort(418));

    // Dressing an unexpected status up as a friendly page hides a bug.
    $response = $this->get('/__teapot');

    expect($response->getStatusCode())->toBe(418)
        ->and($response->getContent())->not->toContain('"component":"Error"');
});
