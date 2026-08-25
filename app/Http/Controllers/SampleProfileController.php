<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationRequestType;
use App\Http\Requests\StoreSampleProfileRequest;
use App\Support\LeadIntake;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * A request to see representative candidate profiles for a named role.
 *
 * No automatic reply goes out: the profiles are assembled by a person, and an
 * instant "here they are" email would promise something nobody has done yet.
 */
class SampleProfileController extends Controller
{
    public function store(StoreSampleProfileRequest $request): RedirectResponse
    {
        $attributes = [...$request->safe()->except('attachment'), 'name' => $request->displayName()];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            // The local disk, like an applicant's resume: a job description is
            // a client document and has no business being publicly reachable.
            $attributes['attachment_path'] = $file->store('lead-attachments', 'local');
            $attributes['attachment_name'] = $file->getClientOriginalName();
        }

        LeadIntake::record($request, $attributes, ConsultationRequestType::SampleProfiles);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you. We\'ve received your request and will review the role requirements. A CorePathBPO representative will contact you within one business day to discuss the next step.'),
        ]);

        return back();
    }
}
