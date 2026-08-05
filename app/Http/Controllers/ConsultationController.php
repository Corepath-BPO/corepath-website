<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationEvent;
use App\Http\Requests\StoreConsultationRequest;
use App\Mail\ConsultationReceivedMail;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function store(StoreConsultationRequest $request): RedirectResponse
    {
        $consultation = Consultation::create([
            ...$request->validated(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // Opens the lead's history, so its timeline starts where the client
        // started it rather than at whatever an admin did to it first.
        $consultation->recordActivity(ConsultationEvent::Submitted);

        Mail::to(config('mail.contacts.general'))->send(new NewConsultationMail($consultation));

        // The client's own receipt. The confirmation on screen goes away when
        // they close the tab, which until now left them with nothing showing
        // they had reached us at all.
        Mail::to($consultation->email, $consultation->name)
            ->send(new ConsultationReceivedMail($consultation));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thanks. Your request has been sent, and our team will reach out within one business day.'),
        ]);

        return back();
    }
}
