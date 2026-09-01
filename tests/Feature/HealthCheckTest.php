<?php

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Symfony\Component\Yaml\Yaml;

/**
 * The platform's health checks used to answer a question nobody was asking.
 *
 * `/up` returned 200 whenever PHP could render a response, the app container
 * pinged FPM's own /ping, and the workers ran pgrep. All three stayed green
 * through four database outages -- 2026-07-28, 07-31, 08-27 and 09-01 -- two
 * of which ran over six hours and ended only because a person noticed. These
 * tests hold every probe to the database the app actually depends on.
 */
test('the health endpoint queries the database before it answers', function () {
    $queries = [];

    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $this->get('/up')->assertOk();

    expect($queries)->toContain('select 1');
});

test('the health endpoint reports 500 when a diagnosis fails', function () {
    // Debug mode rethrows instead of answering, which is not what a container
    // health check sees in production.
    config(['app.debug' => false]);

    Event::listen(DiagnosingHealth::class, function (): void {
        throw new RuntimeException('SQLSTATE[HY000] [2002] No such file or directory');
    });

    $this->get('/up')->assertStatus(500);
});

test('the health command succeeds when the database answers', function () {
    $this->artisan('app:health')->assertExitCode(0);
});

test('the health command fails when a diagnosis fails', function () {
    Event::listen(DiagnosingHealth::class, function (): void {
        throw new RuntimeException('SQLSTATE[HY000] [2002] No such file or directory');
    });

    $this->artisan('app:health')->assertExitCode(1);
});

test('the workers probe the database, not just their own process', function () {
    $compose = Yaml::parseFile(base_path('docker-compose.yml'));

    foreach (['queue', 'scheduler'] as $service) {
        $test = $compose['services'][$service]['healthcheck']['test'] ?? [];

        // Without app:health the probe is pgrep alone, which reports healthy
        // through a database outage -- the whole reason this test exists.
        // (toContain takes needles, not a failure message: a second argument
        // is asserted as another substring.)
        expect(implode(' ', (array) $test))->toContain('app:health');
    }
});

test('the fpm health check probes the health route rather than fpms own ping', function () {
    $script = file_get_contents(base_path('docker/healthcheck-fpm.sh'));

    expect($script)->toContain('REQUEST_URI=/up');
    expect($script)->not->toContain('SCRIPT_NAME=/ping');
});
