<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Models\Announcement;
use App\Models\ContactRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Models\PageView;
use App\Models\PartnerLogo;
use App\Models\Position;
use App\Models\Testimonial;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\HolidayService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return $request->user()->isAdmin()
            ? $this->adminDashboard()
            : $this->staffDashboard($request);
    }

    private function adminDashboard(): Response
    {
        $today = Carbon::today();

        $contactRequestsTableExists = Schema::hasTable('contact_requests');
        $testimonialsTableExists = Schema::hasTable('testimonials');
        $partnerLogosTableExists = Schema::hasTable('partner_logos');

        return Inertia::render('Dashboard', [
            'recruitment' => $this->recruitment(),
            'hr' => [
                'totalStaff' => Employee::count(),
                'activeStaff' => Employee::where('employment_status', EmploymentStatus::Active->value)->count(),
                'presentToday' => TimeEntry::whereDate('work_date', $today)->whereNotNull('clock_in_at')->count(),
                'onLeaveToday' => LeaveRequest::where('status', LeaveStatus::Approved->value)
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->distinct('user_id')
                    ->count('user_id'),
                'pendingLeaves' => LeaveRequest::where('status', LeaveStatus::Pending->value)->count(),
                'pendingMonetizations' => LeaveMonetization::where('status', LeaveStatus::Pending->value)->count(),
                'departments' => Department::count(),
                'positions' => Position::count(),
            ],
            'pendingLeaveRequests' => LeaveRequest::query()
                ->with('user:id,name')
                ->where('status', LeaveStatus::Pending->value)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'employee_name' => $leave->user->name,
                    'leave_type_label' => $leave->leave_type->label(),
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'days' => $leave->days,
                ]),
            'pendingMonetizations' => LeaveMonetization::query()
                ->with('user:id,name')
                ->where('status', LeaveStatus::Pending->value)
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (LeaveMonetization $m): array => [
                    'id' => $m->id,
                    'employee_name' => $m->user->name,
                    'days' => (float) $m->days,
                ]),
            'upcomingLeaves' => LeaveRequest::query()
                ->with('user:id,name')
                ->where('status', LeaveStatus::Approved->value)
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_date')
                ->limit(6)
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'employee_name' => $leave->user->name,
                    'leave_type_label' => $leave->leave_type->label(),
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'days' => $leave->days,
                ]),
            'calendar' => $this->miniCalendar($today),
            'announcements' => $this->announcements(),
            'upcomingHolidays' => HolidayService::upcoming(5),
            'staffOptions' => $this->staffOptions(),
            'leaveTypes' => $this->leaveTypeOptions(),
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
            'analytics' => $this->analytics(),
        ]);
    }

    /**
     * Recruitment (Careers/Applications) summary for the admin dashboard.
     *
     * @return array{
     *   openPostings: int,
     *   totalPostings: int,
     *   totalApplications: int,
     *   newApplications: int,
     *   shortlisted: int,
     *   recentApplications: list<array{id: int, full_name: string, posting_title: ?string, status: string, status_label: string, fit_score: ?int, created_at: ?string}>
     * }
     */
    private function recruitment(): array
    {
        if (! Schema::hasTable('job_applications') || ! Schema::hasTable('job_postings')) {
            return [
                'openPostings' => 0,
                'totalPostings' => 0,
                'totalApplications' => 0,
                'newApplications' => 0,
                'shortlisted' => 0,
                'recentApplications' => [],
            ];
        }

        return [
            'openPostings' => JobPosting::where('is_published', true)->count(),
            'totalPostings' => JobPosting::count(),
            'totalApplications' => JobApplication::count(),
            'newApplications' => JobApplication::where('status', ApplicationStatus::New->value)->count(),
            'shortlisted' => JobApplication::where('status', ApplicationStatus::Shortlisted->value)->count(),
            'recentApplications' => JobApplication::query()
                ->with('jobPosting:id,title')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get()
                ->map(fn (JobApplication $application): array => [
                    'id' => $application->id,
                    'full_name' => $application->full_name,
                    'posting_title' => $application->jobPosting?->title,
                    'status' => $application->status->value,
                    'status_label' => $application->status->label(),
                    'fit_score' => $application->fit_score,
                    'created_at' => $application->created_at?->diffForHumans(),
                ])
                ->all(),
        ];
    }

    private function staffDashboard(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();

        $entry = TimeEntry::openShiftFor($user) ?? TimeEntry::firstOrNew([
            'user_id' => $user->id,
            'work_date' => $today,
        ]);

        return Inertia::render('staff/Dashboard', [
            'today' => [
                'status' => $entry->status(),
                'clock_in_at' => $entry->clock_in_at?->format('g:i A'),
                'meal_break_start_at' => $entry->meal_break_start_at?->format('g:i A'),
                'meal_break_end_at' => $entry->meal_break_end_at?->format('g:i A'),
                'clock_out_at' => $entry->clock_out_at?->format('g:i A'),
                'worked_minutes' => $entry->worked_minutes,
            ],
            'leaveSummary' => [
                'pending' => $user->leaveRequests()->where('status', LeaveStatus::Pending->value)->count(),
                'approvedUpcoming' => $user->leaveRequests()
                    ->where('status', LeaveStatus::Approved->value)
                    ->whereDate('end_date', '>=', $today)
                    ->count(),
            ],
            'recentLeaves' => $user->leaveRequests()
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (LeaveRequest $leave): array => [
                    'id' => $leave->id,
                    'leave_type_label' => $leave->leave_type->label(),
                    'start_date' => $leave->start_date->toDateString(),
                    'end_date' => $leave->end_date->toDateString(),
                    'days' => $leave->days,
                    'status' => $leave->status->value,
                    'status_label' => $leave->status->label(),
                ]),
            'recentAttendance' => $user->timeEntries()
                ->orderByDesc('work_date')
                ->limit(7)
                ->get()
                ->map(fn (TimeEntry $e): array => [
                    'work_date' => $e->work_date->toDateString(),
                    'clock_in_at' => $e->clock_in_at?->format('g:i A'),
                    'clock_out_at' => $e->clock_out_at?->format('g:i A'),
                    'worked_minutes' => $e->worked_minutes,
                ]),
            'announcements' => $this->announcements(),
            'upcomingHolidays' => HolidayService::upcoming(5),
        ]);
    }

    /**
     * Latest published announcements for dashboards.
     *
     * @return list<array<string, mixed>>
     */
    private function announcements(): array
    {
        return Announcement::query()
            ->published()
            ->with('author:id,name')
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->limit(4)
            ->get()
            ->map(fn (Announcement $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'body' => $a->body,
                'is_pinned' => $a->is_pinned,
                'author_name' => $a->author?->name,
                'created_at' => $a->created_at?->diffForHumans(),
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function staffOptions(): array
    {
        return User::query()
            ->where(function ($query): void {
                $query->whereHas('employee')->orWhere('is_admin', true);
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function leaveTypeOptions(): array
    {
        return array_map(
            fn (LeaveType $type): array => ['value' => $type->value, 'label' => $type->label()],
            LeaveType::cases(),
        );
    }

    /**
     * Approved + pending leave events for the current month, for the dashboard mini calendar.
     *
     * @return array{month: string, monthLabel: string, events: list<array{start_date: string, end_date: string, status: string}>}
     */
    private function miniCalendar(Carbon $today): array
    {
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $events = LeaveRequest::query()
            ->whereIn('status', [LeaveStatus::Approved->value, LeaveStatus::Pending->value])
            ->whereDate('start_date', '<=', $monthEnd)
            ->whereDate('end_date', '>=', $monthStart)
            ->get()
            ->map(fn (LeaveRequest $leave): array => [
                'start_date' => $leave->start_date->toDateString(),
                'end_date' => $leave->end_date->toDateString(),
                'status' => $leave->status->value,
            ])
            ->all();

        $holidayDates = array_values(array_unique(array_map(
            fn (array $h): string => $h['date'],
            HolidayService::forMonth($monthStart),
        )));

        return [
            'month' => $monthStart->toDateString(),
            'monthLabel' => $monthStart->format('F Y'),
            'events' => $events,
            'holidayDates' => $holidayDates,
        ];
    }

    /**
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
            ->map(fn ($r) => ['path' => $r->path, 'views' => (int) $r->views])
            ->all();

        $topReferrers = PageView::query()
            ->where('created_at', '>=', $start30d)
            ->whereNotNull('referer_host')
            ->selectRaw('referer_host, COUNT(*) as views')
            ->groupBy('referer_host')
            ->orderByDesc('views')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['host' => $r->referer_host, 'views' => (int) $r->views])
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
