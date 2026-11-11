<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\AttendanceRequestReviewed;
use App\Notifications\CashAdvanceReviewed;
use App\Notifications\LeaveMonetizationReviewed;
use App\Notifications\LeaveReviewed;
use App\Notifications\OvertimeReviewed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Decisions on the current user's own requests -- leave, overtime, attendance
 * corrections, leave cash-outs, cash advances -- for the header bell.
 *
 * Disciplinary outcomes are deliberately not here: the bell is read over
 * someone's shoulder, and those have their own neutral prompt.
 */
class DecisionFeed
{
    /**
     * @var list<class-string>
     */
    public const TYPES = [
        LeaveReviewed::class,
        OvertimeReviewed::class,
        AttendanceRequestReviewed::class,
        LeaveMonetizationReviewed::class,
        CashAdvanceReviewed::class,
    ];

    /**
     * The newest unread decisions.
     *
     * @return list<array{id: string, message: string, approved: bool, at: ?string}>
     */
    public static function unread(User $user, int $limit = 5): array
    {
        return self::unreadQuery($user)
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'message' => $notification->data['message'] ?? self::fallbackMessage($notification),
                'approved' => (bool) ($notification->data['approved'] ?? ($notification->data['status'] ?? null) === 'approved'),
                'at' => $notification->created_at?->diffForHumans(),
            ])
            ->all();
    }

    /**
     * Counted across all of them, not just the few the bell lists.
     */
    public static function unreadCount(User $user): int
    {
        return self::unreadQuery($user)->count();
    }

    /**
     * The page a decision is read on. Falls back to the dashboard for a
     * notification stored before it carried one.
     */
    public static function routeFor(DatabaseNotification $notification): string
    {
        $route = $notification->data['route']
            ?? ($notification->type === CashAdvanceReviewed::class ? 'cash-advances.index' : null);

        return $route !== null && in_array($route, self::ROUTES, true)
            ? route($route)
            : route('dashboard');
    }

    /**
     * Only these pages may be redirected to, whatever a stored row says.
     *
     * @var list<string>
     */
    private const ROUTES = [
        'leaves.index',
        'overtime.index',
        'my-time',
        'cash-advances.index',
    ];

    /**
     * @return Builder<DatabaseNotification>
     */
    private static function unreadQuery(User $user): Builder
    {
        return $user->unreadNotifications()->whereIn('type', self::TYPES)->getQuery();
    }

    /**
     * Cash advance decisions were stored before they carried a message.
     */
    private static function fallbackMessage(DatabaseNotification $notification): string
    {
        $status = (string) ($notification->data['status'] ?? 'reviewed');

        return __('Your cash advance request was :status.', ['status' => $status]);
    }
}
