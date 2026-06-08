<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class TrackPageView
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|whatsapp|telegram|preview|monitor|uptimerobot|pingdom|lighthouse|headlesschrome|axios|curl|wget|python-requests|go-http-client/i';

    private const SKIP_PREFIXES = [
        'admin',
        'dashboard',
        'settings',
        'login',
        'register',
        'logout',
        'forgot-password',
        'reset-password',
        'verify-email',
        'confirm-password',
        'two-factor-challenge',
        'sitemap.xml',
        'robots.txt',
        'up',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->shouldTrack($request, $response)) {
            $this->record($request);
        }

        return $response;
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET')) {
            return false;
        }

        if ($response->getStatusCode() >= 400) {
            return false;
        }

        if ($request->user()) {
            return false;
        }

        $path = ltrim($request->path(), '/');

        foreach (self::SKIP_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return false;
            }
        }

        $userAgent = (string) $request->userAgent();

        if ($userAgent === '' || preg_match(self::BOT_PATTERN, $userAgent)) {
            return false;
        }

        return true;
    }

    private function record(Request $request): void
    {
        try {
            if (! Schema::hasTable('page_views')) {
                return;
            }

            $referer = $request->headers->get('referer');
            $refererHost = null;

            if ($referer) {
                $host = parse_url($referer, PHP_URL_HOST);
                $ownHost = parse_url(config('app.url'), PHP_URL_HOST);
                if ($host && $host !== $ownHost) {
                    $refererHost = $host;
                }
            }

            PageView::create([
                'path' => '/'.ltrim($request->path(), '/'),
                'route_name' => optional($request->route())->getName(),
                'referer' => $referer ? mb_substr($referer, 0, 1000) : null,
                'referer_host' => $refererHost,
                'ip_hash' => hash('sha256', $request->ip().config('app.key')),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Tracking is best-effort. Never break a page render because logging failed.
        }
    }
}
