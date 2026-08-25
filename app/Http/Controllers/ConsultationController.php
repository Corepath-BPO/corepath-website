<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Http\Requests\StoreConsultationRequest;
use App\Mail\ConsultationReceivedMail;
use App\Support\LeadIntake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        $consultation = LeadIntake::record(
            $request,
            [...$request->validated(), 'name' => $request->displayName()],
            ConsultationRequestType::Consultation,
        );

        // The client's own receipt. The confirmation on screen goes away when
        // they close the tab, which until now left them with nothing showing
        // they had reached us at all.
        Mail::to($consultation->email, $consultation->name)
            ->send(new ConsultationReceivedMail($consultation));

        // Recorded so whoever picks the lead up can see the client was already
        // told we had it, and read exactly what they were sent.
        $consultation->recordActivity(ConsultationEvent::AcknowledgementSent, [
            'notified' => true,
            'to' => $consultation->email,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you for contacting CorePathBPO. We\'ve received your information, and a member of our team will contact you within one business day.'),
        ]);

        return back();
    }
}
