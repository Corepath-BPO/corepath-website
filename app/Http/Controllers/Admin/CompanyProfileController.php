<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCompanyProfileRequest;
use App\Models\CompanyProfile;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Stevebauman\Purify\Facades\Purify;

/**
 * Mission, vision, and core values -- edited from the top of the policies page,
 * because that is where staff read them.
 */
class CompanyProfileController extends Controller
{
    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        CompanyProfile::current()->update([
            'mission' => $this->clean($request->string('mission')->value()),
            'vision' => $this->clean($request->string('vision')->value()),
            'core_values' => $this->clean($request->string('core_values')->value()),
            'updated_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Company profile updated.')]);

        return back();
    }

    /**
     * Sanitized markup, or null when the editor was left empty -- an empty
     * paragraph would otherwise count as content and print a blank heading.
     */
    private function clean(string $value): ?string
    {
        $clean = Purify::config('policy')->clean($value);

        return trim(strip_tags($clean)) === '' ? null : $clean;
    }
}
