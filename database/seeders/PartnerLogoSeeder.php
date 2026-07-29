<?php

namespace Database\Seeders;

use App\Models\PartnerLogo;
use Illuminate\Database\Seeder;

/**
 * The homepage trust strip, moved out of the page and into the table.
 *
 * These five were hardcoded in Welcome.vue and rendered whenever the table came
 * back empty, so the site looked populated while the admin screen sat empty and
 * nobody could add or remove one. Their image files stay in public/; only the
 * list becomes data.
 *
 * A seeder rather than a data migration: migrations run under RefreshDatabase,
 * so seeding there would give every test a baseline of five partner logos it
 * did not ask for.
 */
class PartnerLogoSeeder extends Seeder
{
    /**
     * @var list<array{name: string, logo_path: string, website_url: ?string}>
     */
    private const LOGOS = [
        ['name' => 'Axis Industries', 'logo_path' => '/axis-industries-logo.png', 'website_url' => null],
        ['name' => 'Crystal Creek Pest Control', 'logo_path' => '/crystal-creek-logo.png', 'website_url' => null],
        ['name' => 'Texas Home Maintenance Pros', 'logo_path' => '/thmp-logo.png', 'website_url' => null],
        ['name' => 'TexasRenters.com', 'logo_path' => '/texasrenters-logo.webp', 'website_url' => 'https://texasrenters.com'],
        ['name' => 'Texra Realty', 'logo_path' => '/texra-realty.png', 'website_url' => null],
    ];

    /**
     * Matched on logo_path so re-running never duplicates a row, and so any
     * name, website or active flag edited in the admin is left alone.
     */
    public function run(): void
    {
        foreach (self::LOGOS as $logo) {
            PartnerLogo::firstOrCreate(
                ['logo_path' => $logo['logo_path']],
                [
                    'name' => $logo['name'],
                    'website_url' => $logo['website_url'],
                    'is_active' => true,
                ],
            );
        }
    }
}
