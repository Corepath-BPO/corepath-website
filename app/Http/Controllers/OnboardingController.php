<?php

namespace App\Http\Controllers;

use App\Http\Requests\OnboardingPasswordRequest;
use App\Http\Requests\OnboardingProfileRequest;
use App\Support\ImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $employee = $user->employee;

        return Inertia::render('Onboarding', [
            'mustChangePassword' => $user->must_change_password,
            'needsProfile' => $user->onboarded_at === null,
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'photo' => $user->photo_path,
                'employee_number' => $employee?->employee_number,
                'department_name' => $employee?->department?->name,
                'position_title' => $employee?->position?->title,
                'phone' => $employee?->phone,
                'birthdate' => $employee?->birthdate?->toDateString(),
                'gender' => $employee?->gender,
                'civil_status' => $employee?->civil_status,
                'address' => $employee?->address,
                'emergency_contact_name' => $employee?->emergency_contact_name,
                'emergency_contact_phone' => $employee?->emergency_contact_phone,
                'emergency_contact_relationship' => $employee?->emergency_contact_relationship,
                'sss_number' => $employee?->sss_number,
                'philhealth_number' => $employee?->philhealth_number,
                'pagibig_number' => $employee?->pagibig_number,
                'tin' => $employee?->tin,
            ],
        ]);
    }

    public function updatePassword(OnboardingPasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated('password')),
            'must_change_password' => false,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Password updated. Now let\'s complete your profile.'),
        ]);

        return to_route('onboarding.show');
    }

    public function store(OnboardingProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->employee()->firstOrCreate([]);

        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $user->update([
                'photo_path' => ImageStorage::storePublicly($request->file('photo'), 'staff-photos'),
            ]);
        }

        // The admin-assigned employee number is only editable if still blank.
        if ($employee->employee_number !== null) {
            unset($data['employee_number']);
        }

        $employee->update($data);
        $user->update(['onboarded_at' => now()]);

        // Someone who has to certify goes straight to their 201 File; the gate
        // would send them there anyway, and landing on the dashboard first
        // only to be bounced is confusing.
        if ($employee->fresh()->declaration_required) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Profile saved. Now complete your 201 File and read the declaration.'),
            ]);

            return to_route('my.pds.show');
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Welcome aboard! Your profile is complete.'),
        ]);

        return to_route('dashboard');
    }
}
