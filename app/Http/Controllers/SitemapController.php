<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $siteUrl = rtrim(config('seo.defaults.site_url'), '/');
        $pages = config('seo.pages', []);
        $today = now()->toDateString();

        $urls = [];

        foreach ($pages as $routeName => $page) {
            $sitemap = $page['sitemap'] ?? [];

            if (($sitemap['include'] ?? true) === false) {
                continue;
            }

            if (! Route::has($routeName)) {
                continue;
            }

            $path = ltrim(parse_url(route($routeName, [], false), PHP_URL_PATH) ?? '/', '/');
            $loc = $path === '' ? $siteUrl.'/' : $siteUrl.'/'.$path;

            $urls[] = [
                'loc' => $loc,
                'lastmod' => $today,
                'changefreq' => $sitemap['changefreq'] ?? 'monthly',
                'priority' => number_format((float) ($sitemap['priority'] ?? 0.5), 1),
            ];
        }

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
