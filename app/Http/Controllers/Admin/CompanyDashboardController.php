<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConsultationStatus;
use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\PageView;
use App\Models\PartnerLogo;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class CompanyDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $consultationsTableExists = Schema::hasTable('contact_requests');
        $testimonialsTableExists = Schema::hasTable('testimonials');
        $partnerLogosTableExists = Schema::hasTable('partner_logos');
        $postsTableExists = Schema::hasTable('posts');

        return Inertia::render('admin/dashboards/Company', [
            'stats' => [
                'consultations' => $consultationsTableExists ? Consultation::count() : 0,
                'newConsultations' => $consultationsTableExists ? Consultation::where('status', ConsultationStatus::New)->count() : 0,
                // The number that should make someone act: leads with a
                // follow-up owed today or earlier that nobody has closed.
                'dueConsultations' => $consultationsTableExists ? Consultation::query()->dueForFollowUp()->count() : 0,
                'wonConsultations' => $consultationsTableExists ? Consultation::where('status', ConsultationStatus::Won)->count() : 0,
                'testimonials' => $testimonialsTableExists ? Testimonial::count() : 0,
                'publishedTestimonials' => $testimonialsTableExists ? Testimonial::where('is_published', true)->count() : 0,
                'partnerLogos' => $partnerLogosTableExists ? PartnerLogo::count() : 0,
                'activePartnerLogos' => $partnerLogosTableExists ? PartnerLogo::where('is_active', true)->count() : 0,
                'posts' => $postsTableExists ? Post::count() : 0,
                'livePosts' => $postsTableExists ? Post::query()->live()->count() : 0,
                'users' => User::count(),
                'admins' => User::where('is_admin', true)->count(),
            ],
            'analytics' => $this->analytics(),
        ]);
    }

    /**
     * Self-hosted pageview rollups for the last 30 days.
     *
     * @return array{
     *   viewsToday: int,
     *   views7d: int,
     *   views30d: int,
     *   topPages: list<array{path: string, views: int}>,
     *   topReferrers: list<array{host: string, views: int}>,
     *   daily: list<array{date: string, views: int}>
     * }
     */
    private function analytics(): array
    {
        if (! Schema::hasTable('page_views')) {
            return [
                'viewsToday' => 0,
                'views7d' => 0,
                'views30d' => 0,
                'topPages' => [],
                'topReferrers' => [],
                'daily' => [],
            ];
        }

        $now = Carbon::now();
        $startOfToday = $now->copy()->startOfDay();
        $start7d = $now->copy()->subDays(6)->startOfDay();
        $start30d = $now->copy()->subDays(29)->startOfDay();

        $topPages = PageView::query()
            ->where('created_at', '>=', $start30d)
            ->selectRaw('path, COUNT(*) as views')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => ['path' => $row->path, 'views' => (int) $row->views])
            ->all();

        $topReferrers = PageView::query()
            ->where('created_at', '>=', $start30d)
            ->whereNotNull('referer_host')
            ->selectRaw('referer_host, COUNT(*) as views')
            ->groupBy('referer_host')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => ['host' => $row->referer_host, 'views' => (int) $row->views])
            ->all();

        $dailyRaw = PageView::query()
            ->where('created_at', '>=', $start30d)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as views')
            ->groupBy('date')
            ->pluck('views', 'date');

        $daily = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = $now->copy()->subDays($i)->toDateString();
            $daily[] = ['date' => $date, 'views' => (int) ($dailyRaw[$date] ?? 0)];
        }

        return [
            'viewsToday' => PageView::where('created_at', '>=', $startOfToday)->count(),
            'views7d' => PageView::where('created_at', '>=', $start7d)->count(),
            'views30d' => PageView::where('created_at', '>=', $start30d)->count(),
            'topPages' => $topPages,
            'topReferrers' => $topReferrers,
            'daily' => $daily,
        ];
    }
}
