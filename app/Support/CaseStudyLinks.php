<?php

namespace App\Support;

/**
 * The case study an article can point a reader at.
 *
 * config/case-studies.php ships empty, and /case-studies answers 404 until it
 * has an entry. Everything here therefore resolves to null while that is true,
 * so an article never renders a link to a page that is not published yet.
 */
class CaseStudyLinks
{
    /**
     * Every publishable case study, for the picker in the post editor.
     *
     * @return list<array{slug: string, headline: string, client: string|null, industry: string|null, summary: string|null, url: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (config('case-studies.entries', []) as $entry) {
            $slug = $entry['slug'] ?? null;

            if (! is_string($slug) || $slug === '') {
                continue;
            }

            $options[] = [
                'slug' => $slug,
                'headline' => (string) ($entry['headline'] ?? $slug),
                'client' => $entry['client'] ?? null,
                'industry' => $entry['industry'] ?? null,
                'summary' => $entry['summary'] ?? null,
                // The page renders every study on one screen, each anchored by
                // its own slug, so a study is deep-linked rather than routed.
                'url' => route('case-studies', [], false).'#'.$slug,
            ];
        }

        return $options;
    }

    /**
     * One case study by slug, or null when it is not published.
     *
     * @return array{slug: string, headline: string, client: string|null, industry: string|null, summary: string|null, url: string}|null
     */
    public static function find(?string $slug): ?array
    {
        if ($slug === null || $slug === '') {
            return null;
        }

        foreach (self::options() as $option) {
            if ($option['slug'] === $slug) {
                return $option;
            }
        }

        return null;
    }

    /**
     * Slugs that may be saved against a post.
     *
     * @return list<string>
     */
    public static function allowedSlugs(): array
    {
        return array_column(self::options(), 'slug');
    }
}
