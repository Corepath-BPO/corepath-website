<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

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

        $urls = [...$urls, ...$this->postUrls($siteUrl)];

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    /**
     * One entry per live blog article.
     *
     * These cannot come from config/seo.php the way the static pages do -- the
     * set changes every time an article is published. lastmod is the article's
     * own updated_at, so a crawler re-reads a post only when it was edited.
     *
     * @return list<array{loc: string, lastmod: string, changefreq: string, priority: string}>
     */
    private function postUrls(string $siteUrl): array
    {
        if (! Route::has('blog.show') || ! Schema::hasTable('posts')) {
            return [];
        }

        return Post::query()
            ->live()
            ->latest('published_at')
            ->get(['slug', 'updated_at'])
            ->map(fn (Post $post): array => [
                'loc' => $siteUrl.'/blog/'.$post->slug,
                'lastmod' => $post->updated_at?->toDateString() ?? now()->toDateString(),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ])
            ->all();
    }
}
