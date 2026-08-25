<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // Feature tests assert on server-side Inertia responses, not the built
        // frontend, so stub the Vite directive globally. (The page-existence
        // check stays on; tests whose Vue page is not built yet opt out
        // locally via withoutInertiaPageCheck().)
        $this->withoutVite();
    })
    ->in('Feature');

/**
 * A consultation submission that passes validation.
 *
 * The public form asks six required questions. A test that only cares about
 * what happens after a valid submission should not have to restate all six,
 * and should not break the next time the form grows a required field.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function consultationPayload(array $overrides = []): array
{
    return [
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'email' => 'jane@example.com',
        'company' => 'Acme Property Group',
        'industry' => 'property_management',
        'position_wanted' => 'Customer support specialist',
        'message' => 'We need help scaling a support team.',
        ...$overrides,
    ];
}

/**
 * Skip Inertia's page-file existence assertion for a single test whose Vue
 * page has not been built yet (backend implemented ahead of its frontend).
 */
function withoutInertiaPageCheck(): void
{
    config()->set('inertia.testing.ensure_pages_exist', false);
}

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}
