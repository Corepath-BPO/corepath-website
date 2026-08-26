<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * The service and role pages an article is allowed to link a reader to.
 *
 * Derived from config/seo.php rather than listed again here. That file already
 * names every public page, its breadcrumb label, and what it sells; a second
 * hand-written list would be one more thing to keep in step, and the failure
 * mode is an article linking to a page that no longer exists.
 */
class ServiceLinks
{
    /**
     * Every service or role page, in the order config/seo.php lists them.
     *
     * @return list<array{route: string, label: string, blurb: string|null, url: string}>
     */
    public static function catalog(): array
    {
        $links = [];

        foreach (config('seo.pages', []) as $routeName => $page) {
            if (! self::isServicePage($routeName) || ! Route::has($routeName)) {
                continue;
            }

            $links[] = [
                'route' => $routeName,
                'label' => self::label($routeName, $page),
                'blurb' => $page['service']['service_type'] ?? null,
                'url' => route($routeName, [], false),
            ];
        }

        return $links;
    }

    /**
     * The chosen links, in the order the editor saved them.
     *
     * Unknown or renamed route names are dropped rather than rendered: a page
     * that has since been removed from config/seo.php must not become a broken
     * link inside an article nobody has reopened since.
     *
     * @return list<array{route: string, label: string, blurb: string|null, url: string}>
     */
    public static function resolve(mixed $routeNames): array
    {
        if (! is_array($routeNames) || $routeNames === []) {
            return [];
        }

        $catalog = collect(self::catalog())->keyBy('route');

        return collect($routeNames)
            ->filter(fn (mixed $name): bool => is_string($name) && $catalog->has($name))
            ->unique()
            ->map(fn (string $name): array => $catalog->get($name))
            ->values()
            ->all();
    }

    /**
     * Route names that may be saved against a post.
     *
     * @return list<string>
     */
    public static function allowedRoutes(): array
    {
        return array_column(self::catalog(), 'route');
    }

    /**
     * Whether this seo.php page is one of the pages that sells something.
     */
    private static function isServicePage(string $routeName): bool
    {
        return $routeName === 'services'
            || str_starts_with($routeName, 'services.')
            || str_starts_with($routeName, 'roles.');
    }

    /**
     * The short name to show in a link, not the page's full SEO title.
     *
     * @param  array<string, mixed>  $page
     */
    private static function label(string $routeName, array $page): string
    {
        $label = $page['breadcrumb']['label'] ?? null;

        if (is_string($label) && $label !== '') {
            return $label;
        }

        // A page with no breadcrumb is the root of its own trail, so fall back
        // to the title with the site name trimmed off it.
        return trim(explode('|', (string) ($page['title'] ?? $routeName))[0]);
    }
}
