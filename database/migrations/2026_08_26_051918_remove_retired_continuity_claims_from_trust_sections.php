<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Takes two claims off the public continuity section that the office does not
 * actually make good on: a UPS on every workstation, and cross-trained backup
 * staff covering an absent seat.
 *
 * config/trust.php is only what a fresh install is seeded with. The live page
 * reads the trust_sections table, so correcting the config alone would leave
 * the claims on the site until somebody restored defaults by hand -- and doing
 * that would overwrite every other section an admin has edited since launch.
 * Production runs migrations and nothing else, so the correction travels as
 * one.
 *
 * Matched on the exact shipped wording: an admin who has since rewritten
 * either line has said something we are not entitled to overwrite, so it is
 * left alone.
 */
return new class extends Migration
{
    private const RETIRED = 'Cross-trained backup staff, so leave, illness, or a typhoon day does not leave your seat empty.';

    private const OVERSTATED = 'Generator-backed power for the whole office, with a UPS on every workstation to cover the switchover.';

    private const CORRECTED = 'Generator-backed power for the whole office.';

    public function up(): void
    {
        $section = DB::table('trust_sections')->where('slug', 'continuity')->first();

        if ($section === null) {
            return;
        }

        $items = json_decode($section->items, true);

        if (! is_array($items)) {
            return;
        }

        $corrected = array_values(array_filter(
            array_map(
                fn (string $item): string => $item === self::OVERSTATED ? self::CORRECTED : $item,
                $items,
            ),
            fn (string $item): bool => $item !== self::RETIRED,
        ));

        if ($corrected === $items) {
            return;
        }

        DB::table('trust_sections')
            ->where('id', $section->id)
            ->update([
                'items' => json_encode($corrected),
                'updated_at' => now(),
            ]);
    }

    /**
     * Deliberately empty. A rollback must not put a withdrawn claim back on a
     * page prospective clients read as due diligence.
     */
    public function down(): void {}
};
