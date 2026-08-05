<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationEvent;
use App\Enums\Module;
use App\Http\Requests\StoreConsultationRequest;
use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        $owner = $this->defaultOwner();

        $consultation = Consultation::create([
            ...$request->validated(),
            'assigned_to' => $owner?->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Opens the lead's history, so its timeline starts where the client
        // started it rather than at whatever an admin did to it first.
        $consultation->recordActivity(ConsultationEvent::Submitted);

        if ($owner !== null) {
            // Recorded like any other assignment, so the queue does not show a
            // lead with an owner and no explanation of how it got one. No
            // signed-in user here, so the timeline attributes it to System.
            $consultation->recordActivity(ConsultationEvent::Assigned, [
                'to' => $owner->id,
                'to_name' => $owner->name,
            ]);
        }

        Mail::to(config('mail.contacts.general'))->send(new NewConsultationMail($consultation));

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
            'message' => __('Thanks. Your request has been sent, and our team will reach out within one business day.'),
        ]);

        return back();
    }

    /**
     * Who a new lead belongs to before anyone has looked at it.
     *
     * Resolved from the general contact address rather than a hardcoded name,
     * so the person who is emailed about every new lead is the same person it
     * is assigned to -- and moving that responsibility is one env change, not
     * a deploy. An unassigned lead is a lead everybody assumes somebody else
     * is handling.
     */
    private function defaultOwner(): ?User
    {
        $owner = User::query()
            ->withModuleAccess(Module::Company)
            ->where('email', config('mail.contacts.general'))
            ->first();

        if ($owner === null) {
            // Falling back to unassigned is safe -- the queue shows it and the
            // filter finds it -- but silently never assigning would look like
            // the feature was never built, so the gap is recorded.
            Log::warning('No Company-module admin matches the general contact address, so new leads stay unassigned.', [
                'expected_email' => config('mail.contacts.general'),
            ]);
        }

        return $owner;
    }
}
