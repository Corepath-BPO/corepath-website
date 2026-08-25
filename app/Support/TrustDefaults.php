<?php

namespace App\Support;

use App\Models\TrustPage;
use App\Models\TrustSection;

/**
 * Puts the Security, Reliability & Compliance page back to the copy the
 * application ships with, as defined in config/trust.php.
 *
 * The same content the create migration writes on a new deploy, offered again
 * from the editor for the case where a page has been edited into a state
 * nobody wants to rewrite by hand.
 */
class TrustDefaults
{
    /**
     * Rewrite the shipped sections and the page's own heading and intro.
     *
     * Sections an admin wrote themselves are left alone: this restores what
     * CorePathBPO shipped, it does not empty the page. A shipped section that
     * was deleted comes back; one that was edited is overwritten.
     */
    public static function restore(?int $userId = null): void
    {
        TrustPage::current()->update([
            'heading' => config('trust.page.heading'),
            'heading_highlight' => config('trust.page.heading_highlight'),
            'intro' => config('trust.page.intro'),
            'updated_by' => $userId,
        ]);

        foreach (array_values(config('trust.sections', [])) as $index => $section) {
            TrustSection::query()->updateOrCreate(
                ['slug' => $section['slug']],
                [
                    'icon' => $section['icon'],
                    'title' => $section['title'],
                    'summary' => $section['summary'],
                    'items' => $section['items'],
                    'sort_order' => $index + 1,
                    'is_published' => true,
                    'updated_by' => $userId,
                ],
            );
        }
    }

    /**
     * The slugs of the sections the application ships with.
     *
     * The editor marks these so an admin can tell a shipped section, which
     * "restore defaults" will overwrite, from one they wrote themselves.
     *
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_values(array_map(
            fn (array $section): string => $section['slug'],
            config('trust.sections', []),
        ));
    }
}
