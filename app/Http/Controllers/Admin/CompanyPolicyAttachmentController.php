<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyPolicyAttachmentRequest;
use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Files that hang off a policy -- the handbook PDF, a form to fill in.
 *
 * Uploads land on the private disk; staff read them in place through
 * App\Http\Controllers\CompanyPolicyController::preview() and cannot
 * download them. Saving a copy is the publisher's, so it lives here.
 */
class CompanyPolicyAttachmentController extends Controller
{
    public function store(StoreCompanyPolicyAttachmentRequest $request, CompanyPolicy $companyPolicy): RedirectResponse
    {
        $companyPolicy->attachUpload($request->file('file'), $request->validated('title'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File attached.')]);

        return back();
    }

    /**
     * The file as uploaded, for the admin who published it.
     *
     * The only download route the handbook has -- readers get
     * CompanyPolicyController::preview() and nothing that saves.
     */
    public function show(CompanyPolicy $companyPolicy, CompanyPolicyAttachment $attachment): StreamedResponse
    {
        abort_unless($attachment->company_policy_id === $companyPolicy->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }

    public function destroy(CompanyPolicy $companyPolicy, CompanyPolicyAttachment $attachment): RedirectResponse
    {
        // A valid id from another policy must not be deletable through this
        // policy's URL.
        abort_unless($attachment->company_policy_id === $companyPolicy->id, 404);

        $attachment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File removed.')]);

        return back();
    }
}
