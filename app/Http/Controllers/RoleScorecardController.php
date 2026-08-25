<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Http\Requests\StoreRoleScorecardRequest;
use App\Mail\RoleScorecardMail;
use App\Support\LeadIntake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

/**
 * The role scorecard request: a lead in the pipeline and a download in their
 * inbox.
 */
class RoleScorecardController extends Controller
{
    public function store(StoreRoleScorecardRequest $request): RedirectResponse
    {
        $consultation = LeadIntake::record(
            $request,
            [...$request->validated(), 'name' => $request->displayName()],
            ConsultationRequestType::RoleScorecard,
        );

        Mail::to($consultation->email, $consultation->name)
            ->send(new RoleScorecardMail($consultation));

        $consultation->recordActivity(ConsultationEvent::AcknowledgementSent, [
            'notified' => true,
            'to' => $consultation->email,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your Offshore Role Scorecard is ready. Check your email for the download link and instructions for completing it.'),
        ]);

        return back();
    }
}
