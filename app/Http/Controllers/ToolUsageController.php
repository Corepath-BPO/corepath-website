<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationEvent;
use App\Enums\MarketingTool;
use App\Http\Requests\LogToolUsageRequest;
use App\Http\Requests\StoreToolResultsRequest;
use App\Mail\ToolResultsMail;
use App\Models\ToolUsage;
use App\Support\LeadIntake;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * Records what the readiness assessment and savings calculator are being used
 * for, and turns a run into a lead when the visitor asks for their results.
 */
class ToolUsageController extends Controller
{
    /**
     * Log a run, or update the one the browser already started.
     *
     * Answered as JSON rather than as an Inertia redirect: the tools call this
     * in the background while somebody is mid-question, and a page visit would
     * throw away what they had typed.
     */
    public function store(LogToolUsageRequest $request): JsonResponse
    {
        $tool = MarketingTool::from($request->string('tool')->value());

        $attributes = [
            'tool' => $tool,
            'results' => $request->array('results'),
            'score' => $request->integer('score') ?: null,
            'band' => $request->string('band')->value() ?: null,
            'estimated_annual_savings' => $request->input('estimated_annual_savings'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ];

        // A run already claimed by a lead is finished history -- a stale tab
        // must not rewrite what the client actually submitted.
        $usage = ToolUsage::query()
            ->where('token', $request->string('token')->value())
            ->whereNull('consultation_id')
            ->first();

        if ($usage !== null) {
            $usage->update($attributes);
        } else {
            $usage = ToolUsage::create([...$attributes, 'token' => (string) Str::uuid()]);
        }

        return response()->json(['token' => $usage->token]);
    }

    /**
     * Email a visitor their own results, and record them as a lead.
     */
    public function emailResults(StoreToolResultsRequest $request, ToolUsage $toolUsage): RedirectResponse
    {
        $consultation = LeadIntake::record(
            $request,
            [
                ...$request->validated(),
                'name' => $request->displayName(),
                'message' => $this->summary($toolUsage),
            ],
            $toolUsage->tool->requestType(),
        );

        $toolUsage->update(['consultation_id' => $consultation->id]);

        Mail::to($consultation->email, $consultation->name)
            ->send(new ToolResultsMail($toolUsage, $consultation));

        $consultation->recordActivity(ConsultationEvent::AcknowledgementSent, [
            'notified' => true,
            'to' => $consultation->email,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your results are on their way. Check your email for a copy.'),
        ]);

        return back();
    }

    /**
     * The one-line version of a run, written onto the lead so the queue reads
     * as a sentence rather than as a foreign key.
     */
    private function summary(ToolUsage $usage): string
    {
        if ($usage->tool === MarketingTool::ReadinessAssessment) {
            return "Scored {$usage->score}/20 on the readiness assessment ({$usage->band}).";
        }

        $savings = number_format((float) $usage->estimated_annual_savings);

        return "Modelled roughly \${$savings} in estimated annual savings with the calculator.";
    }
}
