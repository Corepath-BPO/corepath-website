<?php

namespace App\Http\Controllers;

use App\Enums\CashAdvanceStatus;
use App\Http\Requests\StoreCashAdvanceRequest;
use App\Models\CashAdvance;
use App\Models\User;
use App\Notifications\CashAdvanceSubmitted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A staff member's own cash advances: what they asked for, and where it got to.
 */
class CashAdvanceController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('cash-advances/Index', [
            'requests' => $request->user()->cashAdvances()
                ->with('reviewer:id,name')
                ->latest('id')
                ->get()
                ->map(fn (CashAdvance $advance): array => [
                    'id' => $advance->id,
                    'amount' => (float) $advance->amount,
                    'reason' => $advance->reason,
                    'needed_on' => $advance->needed_on?->toDateString(),
                    'status' => $advance->status->value,
                    'status_label' => $advance->status->label(),
                    'review_note' => $advance->review_note,
                    'reviewed_at' => $advance->reviewed_at?->toDateTimeString(),
                    'can_withdraw' => $advance->status->isOpen(),
                    'created_at' => $advance->created_at?->toDateTimeString(),
                ])->all(),
        ]);
    }

    public function store(StoreCashAdvanceRequest $request): RedirectResponse
    {
        $advance = $request->user()->cashAdvances()->create([
            'amount' => $request->validated('amount'),
            'reason' => $request->validated('reason'),
            'needed_on' => $request->validated('needed_on'),
            'status' => CashAdvanceStatus::Pending,
        ]);

        // Only the named approvers, never every admin the way leave
        // monetization notifies. A notification naming who asked to borrow
        // money would undo the confidentiality the pages themselves keep.
        Notification::send(User::cashAdvanceApprovers(), new CashAdvanceSubmitted($advance));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cash advance request submitted.'),
        ]);

        return to_route('cash-advances.index');
    }

    public function destroy(Request $request, CashAdvance $cashAdvance): RedirectResponse
    {
        abort_unless($cashAdvance->user_id === $request->user()->id, 403);
        abort_unless($cashAdvance->status->isOpen(), 403);

        $cashAdvance->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Cash advance request withdrawn.'),
        ]);

        return to_route('cash-advances.index');
    }
}
