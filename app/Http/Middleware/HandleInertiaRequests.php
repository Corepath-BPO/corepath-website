<?php

namespace App\Http\Middleware;

use App\Enums\IssuanceStatus;
use App\Models\TimeEntry;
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
            'auth' => [
                'user' => $request->user(),
            ],
            'timeClock' => fn () => $this->timeClock($request),
            'pendingAgreements' => fn () => $this->pendingAgreements($request),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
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
     * The current user's time-clock status for today, used by the header punch toggle.
     *
     * @return array{status: string}|null
     */
    private function timeClock(Request $request): ?array
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $entry = TimeEntry::openShiftFor($user) ?? TimeEntry::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', Carbon::today())
            ->first();

        return ['status' => $entry?->status() ?? 'not_started'];
    }
}
