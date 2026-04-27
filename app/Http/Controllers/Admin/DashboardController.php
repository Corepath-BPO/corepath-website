<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactRequest;
use App\Models\PartnerLogo;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $contactRequestsTableExists = Schema::hasTable('contact_requests');
        $testimonialsTableExists = Schema::hasTable('testimonials');
        $partnerLogosTableExists = Schema::hasTable('partner_logos');

        return Inertia::render('Dashboard', [
            'stats' => [
                'contactRequests' => $contactRequestsTableExists ? ContactRequest::count() : 0,
                'newContactRequests' => $contactRequestsTableExists ? ContactRequest::where('status', 'new')->count() : 0,
                'testimonials' => $testimonialsTableExists ? Testimonial::count() : 0,
                'publishedTestimonials' => $testimonialsTableExists ? Testimonial::where('is_published', true)->count() : 0,
                'partnerLogos' => $partnerLogosTableExists ? PartnerLogo::count() : 0,
                'activePartnerLogos' => $partnerLogosTableExists ? PartnerLogo::where('is_active', true)->count() : 0,
                'users' => User::count(),
                'admins' => User::where('is_admin', true)->count(),
            ],
        ]);
    }
}
