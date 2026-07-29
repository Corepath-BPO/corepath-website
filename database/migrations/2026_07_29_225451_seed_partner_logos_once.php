<?php

use Database\Seeders\PartnerLogoSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Put the homepage trust strip into the table on deploy.
     *
     * The five partners used to be hardcoded in Welcome.vue and shown whenever
     * the table came back empty. That fallback is gone, so an environment whose
     * partner_logos table is empty would render an empty strip -- and deploys
     * run `migrate --force` and nothing else, so a seeder alone would never
     * reach production.
     *
     * A migration rather than a deploy-script seeder call because migrations
     * run exactly once: a seeder on every deploy would resurrect a partner an
     * admin had deliberately deleted.
     */
    public function up(): void
    {
        // Migrations run under RefreshDatabase, so without this every test
        // would start with five partner logos it never asked for.
        if (app()->runningUnitTests()) {
            return;
        }

        // The list lives in the seeder, which matches on logo_path -- so this
        // is a no-op wherever the rows already exist, including any database
        // already seeded by hand.
        (new PartnerLogoSeeder)->run();
    }

    /**
     * Deliberately empty. The rows are content once this has run: an admin may
     * have renamed them, added websites, or hidden one, and a rollback must not
     * throw that away.
     */
    public function down(): void {}
};
