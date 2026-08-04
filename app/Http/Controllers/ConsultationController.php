<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConsultationRequest;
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

        $recipient = config('app.env') === 'local'
            ? 'it@texasrenters.com'
            : config('mail.contacts.general');

        Mail::to($recipient)->send(new NewConsultationMail($consultation));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thanks. Your request has been sent, and our team will reach out within one business day.'),
        ]);

        return back();
    }
}
