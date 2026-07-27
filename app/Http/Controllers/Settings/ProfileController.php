<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Http\Requests\Settings\UpdateEmployeeDetailsRequest;
use App\Support\ImageStorage;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $employee = $user->employee;

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'photo' => $user->photo_path,
            'employee' => $employee === null ? null : [
                'employee_number' => $employee->employee_number,
                'department_name' => $employee->department?->name,
                'position_title' => $employee->position?->title,
                'hire_date' => $employee->hire_date?->toDateString(),
                'tenure' => $employee->tenureForHumans(),
                'phone' => $employee->phone,
                'birthdate' => $employee->birthdate?->toDateString(),
                'gender' => $employee->gender,
                'civil_status' => $employee->civil_status,
                'address' => $employee->address,
                'emergency_contact_name' => $employee->emergency_contact_name,
                'emergency_contact_phone' => $employee->emergency_contact_phone,
                'emergency_contact_relationship' => $employee->emergency_contact_relationship,
                'sss_number' => $employee->sss_number,
                'philhealth_number' => $employee->philhealth_number,
                'pagibig_number' => $employee->pagibig_number,
                'tin' => $employee->tin,
            ],
        ]);
    }

    /**
     * Update the user's employee details and profile photo.
     */
    public function updateDetails(UpdateEmployeeDetailsRequest $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee()->firstOrCreate([]);

        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $user->update([
                'photo_path' => ImageStorage::storePublicly($request->file('photo'), 'staff-photos'),
            ]);
        }

        $employee->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Details updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
