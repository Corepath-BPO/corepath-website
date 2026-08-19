<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCompanyPolicyAttachmentRequest;
use App\Models\CompanyPolicy;
use App\Models\CompanyPolicyAttachment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Files that hang off a policy -- the handbook PDF, a form to fill in.
 *
 * Uploads land on the private disk; staff read them through
 * App\Http\Controllers\CompanyPolicyController::attachment().
 */
class CompanyPolicyAttachmentController extends Controller
{
    public function store(StoreCompanyPolicyAttachmentRequest $request, CompanyPolicy $companyPolicy): RedirectResponse
    {
        $companyPolicy->attachUpload($request->file('file'), $request->validated('title'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('File attached.')]);

        return back();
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
