<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactRequestController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/contact-requests/Index', [
            'requests' => ContactRequest::query()
                ->latest()
                ->get()
                ->map(fn (ContactRequest $contactRequest): array => [
                    'id' => $contactRequest->id,
                    'name' => $contactRequest->name,
                    'email' => $contactRequest->email,
                    'phone' => $contactRequest->phone,
                    'company' => $contactRequest->company,
                    'position_wanted' => $contactRequest->position_wanted,
                    'message' => $contactRequest->message,
                    'status' => $contactRequest->status,
                    'created_at' => $contactRequest->created_at?->diffForHumans(),
                ]),
        ]);
    }

    public function destroy(ContactRequest $contactRequest): RedirectResponse
    {
        $contactRequest->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Contact request deleted.'),
        ]);

        return to_route('admin.contact-requests.index');
    }
}
