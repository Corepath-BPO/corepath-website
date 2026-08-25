<?php

use App\Models\TrustSection;

/**
 * The live page reads trust_sections, not config/trust.php, so a claim removed
 * from the shipped defaults survives on the site until a migration takes it out
 * of the row as well.
 */
$migration = fn () => require database_path(
    'migrations/2026_08_26_051918_remove_retired_continuity_claims_from_trust_sections.php'
);

$retired = 'Cross-trained backup staff, so leave, illness, or a typhoon day does not leave your seat empty.';
$overstated = 'Generator-backed power for the whole office, with a UPS on every workstation to cover the switchover.';

test('the shipped defaults no longer promise a UPS or cross-trained cover', function () use ($retired, $overstated) {
    $items = collect(config('trust.sections'))->firstWhere('slug', 'continuity')['items'];

    expect($items)
        ->not->toContain($retired)
        ->not->toContain($overstated)
        ->toContain('Generator-backed power for the whole office.');
});

test('the migration corrects a section still carrying the retired claims', function () use ($migration, $retired, $overstated) {
    $section = TrustSection::where('slug', 'continuity')->firstOrFail();

    $section->update(['items' => [
        'Primary fiber internet, with a second independent fiber line from a different provider.',
        $overstated,
        'Nightly backups of internal systems, retained off-site, with periodic restore testing.',
        $retired,
        'Escalation contacts you can reach directly during your business hours, not a ticket queue.',
    ]]);

    $migration()->up();

    expect($section->fresh()->items)->toBe([
        'Primary fiber internet, with a second independent fiber line from a different provider.',
        'Generator-backed power for the whole office.',
        'Nightly backups of internal systems, retained off-site, with periodic restore testing.',
        'Escalation contacts you can reach directly during your business hours, not a ticket queue.',
    ]);
});

/**
 * An admin who has rewritten either line has said something of their own, and
 * a migration is not entitled to overwrite it.
 */
test('the migration leaves a rewritten line alone', function () use ($migration) {
    $section = TrustSection::where('slug', 'continuity')->firstOrFail();

    $section->update(['items' => [
        'Generator-backed power for the whole office, with UPS cover on the production floor.',
    ]]);

    $migration()->up();

    expect($section->fresh()->items)->toBe([
        'Generator-backed power for the whole office, with UPS cover on the production floor.',
    ]);
});

test('running the migration twice changes nothing the second time', function () use ($migration, $retired) {
    $section = TrustSection::where('slug', 'continuity')->firstOrFail();

    $section->update(['items' => ['A bullet.', $retired]]);

    $migration()->up();
    $after = $section->fresh()->items;

    $migration()->up();

    expect($section->fresh()->items)->toBe($after)->toBe(['A bullet.']);
});

test('the public security page stops listing the retired claims', function () use ($migration, $retired, $overstated) {
    TrustSection::where('slug', 'continuity')->firstOrFail()->update(['items' => [
        $overstated,
        $retired,
    ]]);

    $migration()->up();

    $body = $this->get(route('security'))->getContent();

    expect($body)
        ->not->toContain('UPS on every workstation')
        ->not->toContain('Cross-trained backup staff');
});
