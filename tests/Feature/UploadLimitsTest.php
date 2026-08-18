<?php

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

/**
 * The deployed upload ceilings and the application's validation rules are two
 * halves of one decision, kept in two files that nothing forces to agree.
 *
 * When they disagree the failure is silent and misleading: PHP discards a body
 * larger than post_max_size before Laravel is reached, taking the CSRF token
 * with it, so a submission the rules would have answered with "this file is too
 * large" dies instead as a bare 413 or 419 with nothing in the log. A job
 * applicant attaching photographed certificates hit exactly this in production
 * -- 55MB of allowed attachments against a 16MB ceiling.
 *
 * These tests derive the requirement from the rules themselves, so a form that
 * later accepts something bigger fails here rather than in production.
 */

/**
 * Every file or image rule in the request classes, with the number of copies of
 * it a single submission may carry.
 *
 * @return array<string, list<array{key: string, kilobytes: int, count: int}>>
 */
function fileRulesByRequest(): array
{
    $requests = [];

    foreach (Finder::create()->files()->in(app_path('Http/Requests'))->name('*.php') as $file) {
        $source = $file->getContents();

        preg_match_all("/'([^']+)'\s*=>\s*\[(.*?)\]/s", $source, $matches, PREG_SET_ORDER);

        $rules = [];

        foreach ($matches as [, $key, $body]) {
            $rules[$key] = $body;
        }

        $found = [];

        foreach ($rules as $key => $body) {
            if (! preg_match("/'(file|image)'/", $body)) {
                continue;
            }

            $kilobytes = ruleMaximum($body, $file->getRealPath());

            expect($kilobytes)->not->toBeNull(
                "[{$key}] in {$file->getFilename()} accepts a file with no max: rule, so no ceiling can be sized against it.",
            );

            $found[] = [
                'key' => $key,
                'kilobytes' => $kilobytes,
                'count' => repeatCount($key, $rules, $file->getRealPath()),
            ];
        }

        if ($found !== []) {
            $requests[$file->getFilename()] = $found;
        }
    }

    return $requests;
}

/**
 * How many files a rule keyed with a wildcard may carry, read from the `max:`
 * on the array rule above it. An uncapped array would let a submission carry
 * any number of files, which no server ceiling can be sized against.
 *
 * @param  array<string, string>  $rules
 */
function repeatCount(string $key, array $rules, string $path): int
{
    if (! Str::contains($key, '*')) {
        return 1;
    }

    $parent = rtrim(Str::before($key, '*'), '.');
    $body = $rules[$parent] ?? null;

    expect($body)->not->toBeNull("[{$key}] in {$path} has no array rule for [{$parent}] to cap it.");

    $count = ruleMaximum($body, $path);

    expect($count)->not->toBeNull("Cannot read the file count [{$parent}] allows in {$path}.");

    return $count;
}

/**
 * The number on a `max:` rule, whether it is written as a literal or as a
 * constant the form also states to the person filling it in.
 */
function ruleMaximum(string $body, string $path): ?int
{
    if (preg_match('/max:(\d+)/', $body, $literal)) {
        return (int) $literal[1];
    }

    if (preg_match("/max:'\s*\.\s*self::([A-Z_]+)/", $body, $constant)) {
        $namespace = preg_match('/namespace\s+([^;]+);/', file_get_contents($path), $found) ? $found[1] : '';

        return (int) constant($namespace.'\\'.basename($path, '.php').'::'.$constant[1]);
    }

    return null;
}

/**
 * A php.ini shorthand size ("192M") in kilobytes.
 */
function iniKilobytes(string $value): int
{
    $units = ['K' => 1, 'M' => 1024, 'G' => 1024 * 1024];

    return (int) $value * ($units[strtoupper(substr(trim($value), -1))] ?? 1 / 1024);
}

function productionPhpSetting(string $name): string
{
    preg_match("/^{$name}\s*=\s*(\S+)/m", file_get_contents(base_path('docker/php/php.ini')), $matches);

    expect($matches)->not->toBeEmpty("docker/php/php.ini does not set [{$name}].");

    return $matches[1];
}

test('no single file the rules accept is larger than upload_max_filesize', function (): void {
    $ceiling = iniKilobytes(productionPhpSetting('upload_max_filesize'));

    foreach (fileRulesByRequest() as $request => $rules) {
        foreach ($rules as $rule) {
            expect($rule['kilobytes'])->toBeLessThanOrEqual(
                $ceiling,
                "{$request} accepts a {$rule['kilobytes']}KB [{$rule['key']}], over the {$ceiling}KB upload_max_filesize.",
            );
        }
    }
});

test('no submission the rules accept is larger than post_max_size', function (): void {
    $ceiling = iniKilobytes(productionPhpSetting('post_max_size'));

    foreach (fileRulesByRequest() as $request => $rules) {
        $total = array_sum(array_map(
            fn (array $rule): int => $rule['kilobytes'] * $rule['count'],
            $rules,
        ));

        expect($total)->toBeLessThanOrEqual(
            $ceiling,
            "{$request} accepts {$total}KB of files at once, over the {$ceiling}KB post_max_size.",
        );
    }
});

test('no submission carries more files than max_file_uploads', function (): void {
    $ceiling = (int) productionPhpSetting('max_file_uploads');

    foreach (fileRulesByRequest() as $request => $rules) {
        $files = array_sum(array_column($rules, 'count'));

        expect($files)->toBeLessThanOrEqual(
            $ceiling,
            "{$request} accepts {$files} files at once, over the max_file_uploads of {$ceiling}.",
        );
    }
});

test('nginx accepts a body as large as PHP does', function (): void {
    // nginx rejects first, so a smaller client_max_body_size would make the
    // PHP ceiling moot; a larger one would have PHP silently discard bodies
    // nginx had already accepted.
    preg_match(
        '/client_max_body_size\s+(\S+);/',
        file_get_contents(base_path('docker/nginx/default.conf')),
        $matches,
    );

    expect($matches)->not->toBeEmpty('docker/nginx/default.conf does not set client_max_body_size.');
    expect(iniKilobytes($matches[1]))->toBe(iniKilobytes(productionPhpSetting('post_max_size')));
});
