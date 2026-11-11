<?php

namespace App\Http\Controllers;

use App\Support\DecisionFeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The bell's "decisions on your requests" items: opening one reads it.
 */
class DecisionNotificationController extends Controller
{
    /**
     * Mark one decision read and take the user to the page it is about.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $decision = $request->user()
            ->notifications()
            ->whereIn('type', DecisionFeed::TYPES)
            ->findOrFail($notification);

        $decision->markAsRead();

        return redirect()->to(DecisionFeed::routeFor($decision));
    }

    /**
     * Clear every decision from the bell at once.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->whereIn('type', DecisionFeed::TYPES)
            ->update(['read_at' => now()]);

        return back();
    }
}
