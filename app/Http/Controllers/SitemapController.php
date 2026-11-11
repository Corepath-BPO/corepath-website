<?php

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use App\Models\JobPosting;
use App\Models\Post;
use App\Models\Spotlight;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $siteUrl = rtrim(config('seo.defaults.site_url'), '/');
        $pages = config('seo.pages', []);
        $contentUpdatedAt = config('seo.defaults.content_updated_at');

        $urls = [];

        foreach ($pages as $routeName => $page) {
            $sitemap = $page['sitemap'] ?? [];

            if (($sitemap['include'] ?? true) === false || ($page['noindex'] ?? false)) {
                continue;
            }

            // A page that is only published once its content exists, or once it
            // is switched on. Listing it before then would submit a URL that
            // answers 404.
            if (isset($sitemap['include_when_config']) && empty(config($sitemap['include_when_config']))) {
                continue;
            }

            if (! Route::has($routeName)) {
                continue;
            }

            $path = ltrim(parse_url(route($routeName, [], false), PHP_URL_PATH) ?? '/', '/');
            $loc = $path === '' ? $siteUrl.'/' : $siteUrl.'/'.$path;

            $urls[] = [
                'loc' => $loc,
                // A fixed date, not today's: a lastmod that moves every day
                // says the whole site changed every day, and stops being read.
                'lastmod' => $sitemap['lastmod'] ?? $contentUpdatedAt,
                'changefreq' => $sitemap['changefreq'] ?? 'monthly',
                'priority' => number_format((float) ($sitemap['priority'] ?? 0.5), 1),
            ];
        }

        $urls = [
            ...$urls,
            ...$this->postUrls($siteUrl),
            ...$this->jobPostingUrls($siteUrl),
            ...$this->albumUrls($siteUrl),
            ...$this->spotlightUrls($siteUrl),
        ];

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

    /**
     * One entry per job posting that is still open.
     *
     * Same reasoning as the articles: the set changes whenever a posting opens
     * or closes, so it cannot live in config/seo.php with the static pages.
     * The application form behind each posting is left out -- it is noindexed.
     *
     * @return list<array{loc: string, lastmod: string, changefreq: string, priority: string}>
     */
    private function jobPostingUrls(string $siteUrl): array
    {
        if (! Route::has('careers.show') || ! Schema::hasTable('job_postings')) {
            return [];
        }

        return JobPosting::query()
            ->open()
            ->latest('published_at')
            ->get(['slug', 'updated_at'])
            ->map(fn (JobPosting $posting): array => [
                'loc' => $siteUrl.'/careers/'.$posting->slug,
                'lastmod' => $posting->updated_at?->toDateString() ?? now()->toDateString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ])
            ->all();
    }

    /**
     * One entry per published album with photos in it.
     *
     * Same reasoning as the articles: the set changes whenever an album is
     * published, so it cannot live in config/seo.php with the static pages.
     *
     * @return list<array{loc: string, lastmod: string, changefreq: string, priority: string}>
     */
    private function albumUrls(string $siteUrl): array
    {
        if (! Schema::hasTable('gallery_albums')) {
            return [];
        }

        return GalleryAlbum::query()
            ->live()
            ->latest('id')
            ->get(['slug', 'category', 'updated_at'])
            // An album's path depends on which public page it belongs to, so
            // it is asked rather than assumed.
            ->filter(fn (GalleryAlbum $album): bool => Route::has($album->category->showRouteName()))
            ->map(fn (GalleryAlbum $album): array => [
                'loc' => $siteUrl.parse_url($album->publicUrl(false), PHP_URL_PATH),
                'lastmod' => $album->updated_at?->toDateString() ?? now()->toDateString(),
                'changefreq' => 'yearly',
                'priority' => '0.5',
            ])
            ->values()
            ->all();
    }

    /**
     * One entry per published Employee Spotlight, at its own address.
     *
     * @return list<array{loc: string, lastmod: string, changefreq: string, priority: string}>
     */
    private function spotlightUrls(string $siteUrl): array
    {
        if (! Route::has('spotlight.show') || ! Schema::hasTable('spotlights')) {
            return [];
        }

        return Spotlight::query()
            ->published()
            ->inFeatureOrder()
            ->get(['slug', 'updated_at'])
            ->map(fn (Spotlight $spotlight): array => [
                'loc' => $siteUrl.$spotlight->publicPath(),
                'lastmod' => $spotlight->updated_at?->toDateString() ?? now()->toDateString(),
                'changefreq' => 'yearly',
                'priority' => '0.5',
            ])
            ->values()
            ->all();
    }
}
