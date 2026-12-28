<?php

namespace App\Http\Middleware;

use App\Enums\ApplicationStatus;
use App\Enums\EvaluationStatus;
use App\Enums\IssuanceStatus;
use App\Enums\KpiReviewStatus;
use App\Enums\LeaveStatus;
use App\Enums\Module;
use App\Enums\RestBreak;
use App\Models\AssetRequest;
use App\Models\AttendanceChangeRequest;
use App\Models\CashAdvance;
use App\Models\DisciplinaryRecord;
use App\Models\EmployeeChangeRequest;
use App\Models\JobApplication;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\TimeEntry;
use App\Notifications\DisciplinaryReplyReceived;
use App\Support\AnnouncementFeed;
use App\Support\AssetRequestApproval;
use App\Support\AwardFeed;
use App\Support\DecisionFeed;
use App\Support\LeaveApproval;
use App\Support\OvertimeApproval;
use App\Support\TradeShow;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // Drives the reminder banner for staff who were already working
            // when the declaration was introduced. They are not blocked, so
            // without a prompt they would never know to certify.
            'pendingDeclaration' => $request->user()?->needsToCertifyFile() ?? false,
            'auth' => [
                'user' => $request->user(),
            ],
            'activeWorkspace' => $this->activeWorkspace($request),
            // The marketing footer offers /case-studies only once there is a
            // study to read: until then the route answers 404.
            'caseStudiesPublished' => config('case-studies.entries', []) !== [],
            // The trade show strip across the public site; null outside the
            // dates it runs. See config/events.php.
            'tradeShowBanner' => fn (): ?array => TradeShow::banner(),
            'timeClock' => fn () => $this->timeClock($request),
            'announcementFeed' => fn () => $this->announcementFeed($request),
            'unreadAnnouncements' => fn () => $this->unreadAnnouncements($request),
            'disciplineNeedingAttention' => fn () => $this->disciplineNeedingAttention($request),
            'unresolvedDiscipline' => fn () => $this->unresolvedDiscipline($request),
            'unacknowledgedDiscipline' => fn () => $this->unacknowledgedDiscipline($request),
            'disciplineRepliesToRead' => fn () => $this->disciplineRepliesToRead($request),
            'kpiReviewsAwaitingMe' => fn () => $this->kpiReviewsAwaitingMe($request),
            'evaluationsAwaitingMe' => fn () => $this->evaluationsAwaitingMe($request),
            'awardFeed' => fn () => $this->awardFeed($request),
            // Approvals and refusals of the user's own leave, overtime,
            // attendance corrections and cash requests, for the bell.
            'decisionFeed' => fn (): array => $request->user() === null ? [] : DecisionFeed::unread($request->user()),
            'unreadDecisions' => fn (): int => $request->user() === null ? 0 : DecisionFeed::unreadCount($request->user()),
            // Whether to offer the approvals screen at all, which is not the
            // same question as whether anything is waiting on it today.
            'supervisesStaff' => fn (): bool => $request->user()?->supervisesAnyone() ?? false,
            // Whether to offer the cash advance queue. Deliberately not tied
            // to admin: see User::isCashAdvanceApprover().
            'reviewsCashAdvances' => fn (): bool => $request->user()?->isCashAdvanceApprover() ?? false,
            'cashAdvancesAwaitingMe' => fn (): int => $request->user()?->isCashAdvanceApprover()
                ? CashAdvance::query()->awaitingDecision()->count()
                : 0,
            'leaveApprovalsAwaitingMe' => fn () => $this->leaveApprovalsAwaitingMe($request),
            'overtimeApprovalsAwaitingMe' => fn () => $this->overtimeApprovalsAwaitingMe($request),
            'assetApprovalsAwaitingMe' => fn () => $this->assetApprovalsAwaitingMe($request),
            'hrApprovals' => fn () => $this->hrApprovals($request),
            'pendingAgreements' => fn () => $this->pendingAgreements($request),
            'pendingAssetRequests' => fn () => $this->pendingAssetRequests($request),
            'newApplications' => fn () => $this->newApplications($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The workspace the current page belongs to, so the sidebar switcher follows
     * the URL instead of drifting from whatever was last stored client-side.
     *
     * Returns null for pages that belong to no workspace (settings, onboarding),
     * which leaves the current selection untouched.
     */
    private function activeWorkspace(Request $request): ?string
    {
        $routeName = $request->route()?->getName();

        if ($routeName === null) {
            return null;
        }

        if ($routeName === 'dashboard') {
            return 'personal';
        }

        return Module::fromRouteName($routeName)?->value;
    }

    /**
     * Number of the current user's issuances awaiting their signature.
     */
    private function pendingAgreements(Request $request): int
    {
        $employee = $request->user()?->employee;

        if ($employee === null) {
            return 0;
        }

        return $employee->issuances()
            ->where('status', IssuanceStatus::Pending)
            ->count();
    }

    /**
     * Leave filed by this account's own reports and still waiting on them.
     *
     * Drives the sidebar entry as well as its badge: a zero means nobody
     * reports to this account, and the link is not offered at all.
     */
    private function leaveApprovalsAwaitingMe(Request $request): int
    {
        $user = $request->user();

        if ($user === null || ! $user->supervisesAnyone()) {
            return 0;
        }

        return LeaveApproval::pendingCountFor($user);
    }

    /**
     * Overtime filed by this account's own reports and still waiting on them.
     *
     * Drives the badge only: the sidebar entry itself follows supervisesStaff,
     * so a supervisor with an empty queue still has somewhere to look.
     */
    private function overtimeApprovalsAwaitingMe(Request $request): int
    {
        $user = $request->user();

        if ($user === null || ! $user->supervisesAnyone()) {
            return 0;
        }

        return OvertimeApproval::pendingCountFor($user);
    }

    /**
     * Asset requests filed by this account's own reports and still waiting on
     * their endorsement.
     */
    private function assetApprovalsAwaitingMe(Request $request): int
    {
        $user = $request->user();

        if ($user === null || ! $user->supervisesAnyone()) {
            return 0;
        }

        return AssetRequestApproval::pendingCountFor($user);
    }

    /**
     * Number of pending asset requests Inventory admins can act on now --
     * those still with a supervisor are not theirs yet.
     */
    private function pendingAssetRequests(Request $request): int
    {
        $user = $request->user();

        if ($user === null || ! $user->canAccessModule(Module::Inventory)) {
            return 0;
        }

        return AssetRequest::readyForInventory()->count();
    }

    /**
     * Applications nobody has triaged yet, for the header bell. Scoped to
     * Recruitment rather than every admin: that is the module that owns
     * /admin/applications, so anyone else would only get a 403 from the link.
     */
    private function newApplications(Request $request): int
    {
        $user = $request->user();

        if ($user === null || ! $user->canAccessModule(Module::Recruitment)) {
            return 0;
        }

        return JobApplication::where('status', ApplicationStatus::New)->count();
    }

    /**
     * The latest announcements for the header bell, so they are reachable from
     * every page rather than only the dashboards that render a feed.
     *
     * @return list<array{id: int, title: string, body: string, is_pinned: bool, author_name: ?string, created_at: ?string}>
     */
    private function announcementFeed(Request $request): array
    {
        $user = $request->user();

        return $user === null ? [] : AnnouncementFeed::latest($user);
    }

    /**
     * Published announcements the current user has never opened, for the bell
     * badge. Counting what exists rather than what is unread left a number
     * nobody could clear.
     */
    private function unreadAnnouncements(Request $request): int
    {
        $user = $request->user();

        return $user === null ? 0 : AnnouncementFeed::unreadCount($user);
    }

    /**
     * The newest award for the header bell, so recognition reaches people who
     * never open the dashboard the honoree card sits on.
     *
     * @return array{id: int, title: string, recipient: string, period: string, is_mine: bool, is_public: bool}|null
     */
    private function awardFeed(Request $request): ?array
    {
        $user = $request->user();

        return $user === null ? null : AwardFeed::latest($user);
    }

    /**
     * Disciplinary records still waiting on the current user: something not
     * yet acknowledged, or still owed their written explanation.
     *
     * Drives the bell item. The bell is read over someone's shoulder in an
     * open office, so it says only "an HR record" -- never "discipline",
     * never a count.
     */
    private function disciplineNeedingAttention(Request $request): int
    {
        $employee = $request->user()?->employee;

        return $employee === null ? 0 : $employee->disciplinaryRecords()
            ->needsAttention()
            ->count();
    }

    /**
     * Disciplinary records the current user has that are not yet closed,
     * including replies still awaiting HR's conclusion. For the sidebar badge.
     */
    private function unresolvedDiscipline(Request $request): int
    {
        $employee = $request->user()?->employee;

        return $employee === null ? 0 : $employee->disciplinaryRecords()
            ->unresolved()
            ->count();
    }

    /**
     * Replies to disciplinary records that the current user -- the supervisor,
     * or whoever filed the record -- has not yet opened the team screen to
     * read. HR is left out: its bell already counts replies awaiting review.
     */
    private function disciplineRepliesToRead(Request $request): int
    {
        $user = $request->user();

        if ($user === null || $user->canAccessModule(Module::Hr)) {
            return 0;
        }

        return $user->unreadNotifications()
            ->where('type', DisciplinaryReplyReceived::class)
            ->count();
    }

    /**
     * Disciplinary records with something the current user has not yet
     * confirmed reading: the record, HR's decision on it, or a file HR added.
     * For the banner on every page, which asks for the acknowledgement only.
     */
    private function unacknowledgedDiscipline(Request $request): int
    {
        $employee = $request->user()?->employee;

        return $employee === null ? 0 : $employee->disciplinaryRecords()
            ->unacknowledged()
            ->count();
    }

    /**
     * KPI reviews waiting on the current user: a self-assessment they have not
     * submitted, or a released review they have not confirmed reading.
     *
     * Counted for the sidebar badge only, and kept out of the header bell: the
     * bell is read over someone's shoulder in an open office, and a count
     * beside the word "review" tells the room that somebody's performance is
     * being discussed.
     */
    private function kpiReviewsAwaitingMe(Request $request): int
    {
        $employee = $request->user()?->employee;

        if ($employee === null) {
            return 0;
        }

        return $employee->kpiReviews()
            ->where(function ($query): void {
                $query
                    ->where(fn ($draft) => $draft
                        ->where('status', KpiReviewStatus::Draft)
                        ->whereNull('self_assessed_at'))
                    ->orWhere(fn ($released) => $released
                        ->where('status', KpiReviewStatus::Released)
                        ->whereNull('acknowledged_at'));
            })
            ->count();
    }

    /**
     * Semi-annual appraisals waiting on the current user: a self-assessment
     * they have not submitted, or a released one they have not confirmed
     * reading.
     *
     * Counted for the sidebar badge only, and kept out of the header bell for
     * the same reason as discipline and the KPI reviews: the bell is read over
     * someone's shoulder, and a count beside the word "appraisal" tells the
     * room that somebody's job is being discussed.
     */
    private function evaluationsAwaitingMe(Request $request): int
    {
        $employee = $request->user()?->employee;

        if ($employee === null) {
            return 0;
        }

        return $employee->performanceEvaluations()
            ->where(function ($query): void {
                $query
                    ->where(fn ($draft) => $draft
                        ->where('status', EvaluationStatus::Draft)
                        ->whereNull('self_assessed_at'))
                    ->orWhere(fn ($released) => $released
                        ->where('status', EvaluationStatus::Released)
                        ->whereNull('acknowledged_at'));
            })
            ->count();
    }

    /**
     * Queues awaiting an HR admin's decision, surfaced in the header bell so they
     * are visible away from the HR dashboard. Zeroed for everyone else.
     *
     * Discipline is a bare count here, never a name: the bell is read over
     * someone's shoulder, and the list it links to is behind the HR module.
     *
     * @return array{leaves: int, changeRequests: int, monetizations: int, attendanceRequests: int, overtime: int, overtimeSince: string|null, disciplineReviews: int}
     */
    private function hrApprovals(Request $request): array
    {
        $user = $request->user();

        if ($user === null || ! $user->canAccessModule(Module::Hr)) {
            return ['leaves' => 0, 'changeRequests' => 0, 'monetizations' => 0, 'attendanceRequests' => 0, 'overtime' => 0, 'overtimeSince' => null, 'disciplineReviews' => 0];
        }

        $pendingOvertime = OvertimeRequest::query()
            ->awaitingDecision()
            ->selectRaw('count(*) as aggregate, min(work_date) as oldest')
            ->first();

        return [
            'leaves' => LeaveRequest::where('status', LeaveStatus::Pending->value)->count(),
            'changeRequests' => EmployeeChangeRequest::query()->pending()->count(),
            'monetizations' => LeaveMonetization::where('status', LeaveStatus::Pending->value)->count(),
            'attendanceRequests' => AttendanceChangeRequest::query()->pending()->count(),
            'overtime' => (int) $pendingOvertime?->aggregate,
            // The admin list opens on the current month, so the bell links from
            // the oldest undecided request -- otherwise last month's would be
            // counted here and missing there.
            'overtimeSince' => $pendingOvertime?->oldest === null
                ? null
                : Carbon::parse($pendingOvertime->oldest)->toDateString(),
            'disciplineReviews' => DisciplinaryRecord::query()->awaitingReview()->count(),
        ];
    }

    /**
     * The current user's time-clock status for today, used by the header punch toggle.
     *
     * While on a break it also carries when the break began and how long it
     * may run, for the floating break timer.
     *
     * @return array{status: string, meal_break?: array{started_at: int, allowed_minutes: int}, rest_break?: array{key: string, label: string, started_at: int, allowed_minutes: int}}|null
     */
    private function timeClock(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        // Only an open shift counts. A completed one must not linger here: the
        // toggle hides Punch In unless the status is not_started, and staff can
        // now start another shift the same day for overtime or a call-in.
        $entry = TimeEntry::openShiftFor($user);
        $status = $entry?->status() ?? 'not_started';

        if ($status !== 'on_break') {
            return ['status' => $status];
        }

        if (($restBreak = $entry->activeRestBreak()) !== null) {
            return [
                'status' => $status,
                'rest_break' => [
                    'key' => $restBreak->value,
                    'label' => $restBreak->label(),
                    'started_at' => $entry->restBreakStart($restBreak)->getTimestampMs(),
                    'allowed_minutes' => RestBreak::ALLOWED_MINUTES,
                ],
            ];
        }

        return [
            'status' => $status,
            'meal_break' => [
                'started_at' => $entry->meal_break_start_at->getTimestampMs(),
                'allowed_minutes' => $entry->mealBreakAllowanceMinutes(),
            ],
        ];
    }
}
