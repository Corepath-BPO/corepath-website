<?php

use Symfony\Component\Yaml\Yaml;

/**
 * Docker resolves a bind mount to its target inode when the container starts.
 * Mounting `mysqld.sock` itself therefore pins the inode that existed then, and
 * the moment mysqld restarts -- unattended-upgrades does this unprompted -- it
 * unlinks that socket and creates a new one, leaving every container connected
 * to an orphan. The whole site 500s with SQLSTATE[HY000] [2002] while mysqld is
 * healthy and compose still reports every container healthy, because the FPM
 * health check never touches the database. It happened on 2026-07-28 and again
 * on 2026-07-31. Mounting the directory makes the replacement socket visible on
 * its own.
 *
 * @return array<string, list<string>>
 */
function composeServiceVolumes(): array
{
    $compose = Yaml::parseFile(base_path('docker-compose.yml'));

    return array_map(
        fn (array $service): array => $service['volumes'] ?? [],
        $compose['services'],
    );
}

test('no service mounts the mysql socket file', function () {
    $offenders = [];

    foreach (composeServiceVolumes() as $service => $volumes) {
        foreach ($volumes as $volume) {
            if (str_contains($volume, 'mysqld.sock')) {
                $offenders[] = "{$service}: {$volume}";
            }
        }
    }

    expect($offenders)->toBe([]);
});

test('every service that reaches mysql mounts the socket directory', function () {
    // The four services built from the app image all talk to the database, and
    // docker-compose.yml's header asks that their blocks stay in step.
    foreach (['app', 'migrate', 'queue', 'scheduler'] as $service) {
        $volumes = composeServiceVolumes()[$service] ?? null;

        expect($volumes)->not->toBeNull("Service [{$service}] is missing from docker-compose.yml.");
        expect($volumes)->toContain('${DB_SOCKET_DIR:-/var/run/mysqld}:/var/run/mysqld');
    }
});

test('the socket path the app dials sits inside the mounted directory', function () {
    // Mounting the right directory is useless if DB_SOCKET points elsewhere.
    expect(config('database.connections.mysql.unix_socket'))
        ->toStartWith('/var/run/mysqld/')
        ->not->toBe('/var/run/mysqld/');
})->skip(
    fn () => config('database.connections.mysql.unix_socket') === '',
    'No socket configured -- this environment connects over TCP.',
);
