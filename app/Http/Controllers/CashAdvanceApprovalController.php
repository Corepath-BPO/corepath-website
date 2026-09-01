<?php

namespace App\Http\Controllers;

use App\Enums\CashAdvanceStatus;
use App\Models\CashAdvance;
use App\Notifications\CashAdvanceReviewed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cash advance review, for the people named in config/cash_advance.php.
 *
 * Sits under /my rather than /admin on purpose. Admin sections are gated by
 * EnsureModuleAccess, which fails open for any route group not mapped to a
 * module -- a new admin area is readable by every admin until somebody
 * remembers to map it. These requests are the last thing that should depend
 * on remembering. The route carries its own gate instead, and being an
 * administrator has no bearing on reaching it.
 */
class CashAdvanceApprovalController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('cash-advances/Approvals', [
            'requests' => CashAdvance::query()
                ->with(['requester:id,name', 'requester.employee:id,user_id,employee_number', 'reviewer:id,name'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (CashAdvance $advance): array => $this->present($advance))
                ->all(),
        ]);
    }

    public function approve(Request $request, CashAdvance $cashAdvance): RedirectResponse
    {
        return $this->decide($request, $cashAdvance, CashAdvanceStatus::Approved, __('Cash advance approved.'));
    }

    public function decline(Request $request, CashAdvance $cashAdvance): RedirectResponse
    {
        return $this->decide($request, $cashAdvance, CashAdvanceStatus::Declined, __('Cash advance declined.'));
    }

    /**
     * Record a decision once. A request already decided is not re-decidable:
     * the requester has been told the outcome, and a second answer would
     * silently replace it.
     */
    private function decide(
        Request $request,
        CashAdvance $cashAdvance,
        CashAdvanceStatus $status,
        string $message,
    ): RedirectResponse {
        abort_unless($cashAdvance->status->isOpen(), 403);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $cashAdvance->update([
            'status' => $status,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $cashAdvance->requester?->notify(new CashAdvanceReviewed($cashAdvance));

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('cash-advances.approvals.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function present(CashAdvance $advance): array
    {
        return [
            'id' => $advance->id,
            'requester_name' => $advance->requester?->name,
            'employee_number' => $advance->requester?->employee?->employee_number,
            'amount' => (float) $advance->amount,
            'reason' => $advance->reason,
            'needed_on' => $advance->needed_on?->toDateString(),
            'status' => $advance->status->value,
            'status_label' => $advance->status->label(),
            'is_open' => $advance->status->isOpen(),
            'review_note' => $advance->review_note,
            'reviewer_name' => $advance->reviewer?->name,
            'reviewed_at' => $advance->reviewed_at?->toDateTimeString(),
            'created_at' => $advance->created_at?->toDateTimeString(),
        ];
    }
}
