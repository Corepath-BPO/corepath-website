<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\NewContactRequestMail;
use App\Models\ContactRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class ContactRequestController extends Controller
{
    public function store(StoreContactRequest $request): RedirectResponse
    {
        $contactRequest = ContactRequest::create([
            ...$request->validated(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $recipient = config('app.env') === 'local'
            ? 'it@texasrenters.com'
            : 'john@corepathbpo.com';

        Mail::to($recipient)->send(new NewContactRequestMail($contactRequest));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thanks. Your request has been sent, and our team will reach out within one business day.'),
        ]);

        return back();
    }
}
