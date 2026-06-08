<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Http\Requests\StoreLeaveMonetizationRequest;
use App\Models\LeaveMonetization;
use App\Models\User;
use App\Notifications\LeaveMonetizationSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class LeaveMonetizationController extends Controller
{
    public function store(StoreLeaveMonetizationRequest $request): RedirectResponse
    {
        $monetization = $request->user()->leaveMonetizations()->create([
            'days' => $request->validated('days'),
            'reason' => $request->validated('reason'),
            'status' => LeaveStatus::Pending,
        ]);

        $admins = User::where('is_admin', true)->get();
        Notification::send($admins, new LeaveMonetizationSubmitted($monetization));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cash-out request submitted for approval.'),
        ]);

        return to_route('leaves.index');
    }

    public function destroy(Request $request, LeaveMonetization $leaveMonetization): RedirectResponse
    {
        abort_unless($leaveMonetization->user_id === $request->user()->id, 403);
        abort_unless($leaveMonetization->status === LeaveStatus::Pending, 403);

        $leaveMonetization->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cash-out request withdrawn.'),
        ]);

        return to_route('leaves.index');
    }
}
