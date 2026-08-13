<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * The mobile shell's launch probe.
 *
 * It is asked before anybody has signed in, so the thing worth locking in is
 * that it stays reachable without a session -- and that its shape does not
 * drift, because a shipped build cannot be changed to follow it.
 */
it('answers without a session', function (): void {
    $this->getJson(route('mobile.config'))
        ->assertOk()
        ->assertJsonStructure(['client' => ['minimum_version', 'download_url']]);
});

it('accepts any version until a minimum is set', function (): void {
    config(['mobile.minimum_version' => null]);

    $this->getJson(route('mobile.config'))
        ->assertOk()
        ->assertJsonPath('client.minimum_version', null);
});

it('carries the minimum version and where to get it', function (): void {
    // The only lever over a build already installed on somebody's phone.
    config([
        'mobile.minimum_version' => '1.2.0',
        'mobile.download_url' => 'https://testflight.apple.com/join/example',
    ]);

    $this->getJson(route('mobile.config'))
        ->assertOk()
        ->assertJsonPath('client.minimum_version', '1.2.0')
        ->assertJsonPath('client.download_url', 'https://testflight.apple.com/join/example');
});

it('is not behind the onboarding or admin gates', function (): void {
    // Every web route sits behind auth, which is why this one is not a web
    // route: the shell has to ask before a session exists.
    expect(collect(app('router')->getRoutes()->getByName('mobile.config')->gatherMiddleware()))
        ->not->toContain('auth')
        ->not->toContain('onboarded')
        ->not->toContain('admin');
});
