<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Everything a crawler reads about the page currently being rendered.
 *
 * Assembled here rather than inside app.blade.php because SSR is off: the head
 * Blade renders is the only copy a search engine ever sees, and the metadata
 * for twenty-odd public pages plus their schema graph is more than a template
 * should be asked to carry.
 *
 * Nearly all of it comes from config/seo.php, keyed by route name. A controller
 * rendering one record rather than one route -- a blog article, a job posting
 * -- puts the same keys on the request under 'seoOverrides' instead.
 */
class PageSeo
{
    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     canonical: string,
     *     image: string,
     *     type: string,
     *     robots: ?string,
     *     schemas: list<array<string, mixed>>,
     * }
     */
    public static function forRequest(Request $request): array
    {
        $defaults = config('seo.defaults');
        $siteUrl = self::siteUrl();
        $routeName = $request->route()?->getName();
        // Indexed rather than looked up with config('seo.pages.'.$routeName):
        // a route name like roles.construction-estimator reads as nesting
        // through dot notation, and every dotted page silently fell back to
        // the site defaults.
        $page = config('seo.pages', [])[$routeName] ?? [];
        $overrides = $request->attributes->get('seoOverrides', []);

        $title = $overrides['title'] ?? $page['title'] ?? $defaults['title'];
        $description = $overrides['description'] ?? $page['description'] ?? $defaults['description'];
        $imagePath = $overrides['image'] ?? $page['image'] ?? $defaults['image'];
        $canonical = $overrides['canonical'] ?? $page['canonical'] ?? self::canonicalFor($request->path());

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'image' => str_starts_with($imagePath, 'http')
                ? $imagePath
                : $siteUrl.'/'.ltrim($imagePath, '/'),
            'type' => $overrides['type'] ?? 'website',
            // A page kept out of the index says so in the head. Always
            // "follow": an excluded page still passes value through its links.
            'robots' => ($overrides['noindex'] ?? $page['noindex'] ?? false) ? 'noindex,follow' : null,
            'schemas' => self::schemas($routeName, $page, $overrides, $canonical, $description),
        ];
    }

    /**
     * The absolute URL of a path on the public site, without a trailing slash
     * -- except the homepage, which is only ever the slash.
     */
    public static function canonicalFor(string $path): string
    {
        $path = trim($path, '/');
        $siteUrl = self::siteUrl();

        return $path === '' ? $siteUrl.'/' : $siteUrl.'/'.$path;
    }

    public static function siteUrl(): string
    {
        return rtrim(config('seo.defaults.site_url'), '/');
    }

    /**
     * The JSON-LD blocks for this page: the two site-wide entities every page
     * carries, then whatever the page itself is.
     *
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>  $overrides
     * @return list<array<string, mixed>>
     */
    private static function schemas(
        ?string $routeName,
        array $page,
        array $overrides,
        string $canonical,
        string $description,
    ): array {
        $siteUrl = self::siteUrl();

        $schemas = [self::organization(), self::website()];

        if ($routeName === 'services') {
            $schemas[] = self::serviceCatalog($canonical, $description);
        }

        if (isset($page['service'])) {
            $schemas[] = self::service($page['service'], $canonical, $description);
        }

        // A page that shows its own questions publishes them as FAQ schema.
        // Two pages must never publish the same set: repeated FAQ blocks are
        // what gets rich results withdrawn.
        if (isset($page['faq_config'])) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $canonical.'#faq',
                'mainEntity' => array_map(fn (array $q): array => [
                    '@type' => 'Question',
                    'name' => $q['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['answer']],
                ], config($page['faq_config'], [])),
            ];
        }

        if ($routeName === 'contact') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'ContactPage',
                'url' => $canonical,
                'about' => ['@id' => $siteUrl.'/#organization'],
            ];
        }

        if ($routeName === 'about') {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'AboutPage',
                'url' => $canonical,
                'about' => ['@id' => $siteUrl.'/#organization'],
            ];
        }

        $breadcrumb = self::breadcrumb($page, $overrides, $canonical);

        if ($breadcrumb !== null) {
            $schemas[] = $breadcrumb;
        }

        if (isset($overrides['schema'])) {
            $schemas[] = $overrides['schema'];
        }

        return $schemas;
    }

    /**
     * @return array<string, mixed>
     */
    private static function organization(): array
    {
        $defaults = config('seo.defaults');
        $org = config('seo.organization', []);
        $siteUrl = self::siteUrl();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $siteUrl.'/#organization',
            'name' => $defaults['site_name'],
            'alternateName' => $org['alternate_name'] ?? null,
            'legalName' => $org['legal_name'] ?? $defaults['site_name'],
            'url' => $siteUrl,
            'logo' => $siteUrl.'/'.ltrim($defaults['image'], '/'),
            'description' => $org['description'] ?? null,
            'email' => $org['email'] ?? null,
            'telephone' => $org['telephone'] ?? null,
            'areaServed' => $org['area_served'] ?? null,
            'address' => isset($org['address']) ? [
                '@type' => 'PostalAddress',
                'streetAddress' => $org['address']['street'] ?? null,
                'addressLocality' => $org['address']['locality'] ?? null,
                'addressRegion' => $org['address']['region'] ?? null,
                'postalCode' => $org['address']['postal_code'] ?? null,
                'addressCountry' => $org['address']['country'] ?? null,
            ] : null,
            'sameAs' => ! empty($org['same_as'] ?? []) ? array_values($org['same_as']) : null,
        ], fn ($value): bool => $value !== null && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    private static function website(): array
    {
        $siteUrl = self::siteUrl();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $siteUrl.'/#website',
            'url' => $siteUrl,
            'name' => config('seo.defaults.site_name'),
            'publisher' => ['@id' => $siteUrl.'/#organization'],
            'inLanguage' => 'en-US',
        ];
    }

    /**
     * The whole offer catalog, which belongs only to /services. Every other
     * commercial page describes the one service it is about.
     *
     * @return array<string, mixed>
     */
    private static function serviceCatalog(string $canonical, string $description): array
    {
        $siteUrl = self::siteUrl();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            '@id' => $canonical.'#service',
            'serviceType' => 'Business Process Outsourcing',
            'provider' => ['@id' => $siteUrl.'/#organization'],
            'areaServed' => ['@type' => 'Country', 'name' => 'United States'],
            'name' => 'Dedicated Offshore Teams',
            'description' => $description,
            'url' => $canonical,
            'hasOfferCatalog' => [
                '@type' => 'OfferCatalog',
                'name' => 'CorePathBPO Services',
                'itemListElement' => array_map(fn (string $service): array => [
                    '@type' => 'Offer',
                    'itemOffered' => ['@type' => 'Service', 'name' => $service],
                ], config('seo.services', [])),
            ],
        ];
    }

    /**
     * The single service an industry or role page sells.
     *
     * @param  array{name: string, service_type?: string, audience?: string}  $service
     * @return array<string, mixed>
     */
    private static function service(array $service, string $canonical, string $description): array
    {
        $siteUrl = self::siteUrl();

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            '@id' => $canonical.'#service',
            'name' => $service['name'],
            'serviceType' => $service['service_type'] ?? null,
            'url' => $canonical,
            'description' => $description,
            'provider' => ['@id' => $siteUrl.'/#organization'],
            'areaServed' => ['@type' => 'Country', 'name' => 'United States'],
            'audience' => isset($service['audience']) ? [
                '@type' => 'BusinessAudience',
                'audienceType' => $service['audience'],
            ] : null,
        ], fn ($value): bool => $value !== null);
    }

    /**
     * The breadcrumb trail, as structured data.
     *
     * Static pages describe their own place in config/seo.php -- a label, and
     * the route name of the page above them. A page rendered for one record
     * cannot, so its controller passes a ready-made trail in the overrides.
     *
     * The wording here has to match the trail the page itself displays.
     *
     * @param  array<string, mixed>  $page
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>|null
     */
    private static function breadcrumb(array $page, array $overrides, string $canonical): ?array
    {
        $trail = $overrides['breadcrumbs'] ?? self::configuredTrail($page, $canonical);

        if ($trail === []) {
            return null;
        }

        $siteUrl = self::siteUrl();

        $items = [['name' => 'Home', 'url' => $siteUrl.'/'], ...$trail];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $canonical.'#breadcrumb',
            'itemListElement' => array_values(array_map(fn (int $index, array $item): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], array_keys($items), $items)),
        ];
    }

    /**
     * The trail for a page that declares one in config/seo.php, walked upwards
     * from the current page through its parents. The homepage declares none:
     * it is the root of every trail and never a page in its own.
     *
     * @param  array<string, mixed>  $page
     * @return list<array{name: string, url: string}>
     */
    private static function configuredTrail(array $page, string $canonical): array
    {
        if (! isset($page['breadcrumb'])) {
            return [];
        }

        $trail = [['name' => $page['breadcrumb']['label'], 'url' => $canonical]];
        $parentRoute = $page['breadcrumb']['parent'] ?? null;

        while ($parentRoute !== null) {
            $parent = config('seo.pages', [])[$parentRoute] ?? null;

            if ($parent === null || ! isset($parent['breadcrumb'])) {
                break;
            }

            array_unshift($trail, [
                'name' => $parent['breadcrumb']['label'],
                'url' => $parent['canonical'] ?? self::canonicalFor(
                    parse_url(route($parentRoute, [], false), PHP_URL_PATH) ?? '/'
                ),
            ]);

            $parentRoute = $parent['breadcrumb']['parent'] ?? null;
        }

        return $trail;
    }
}
