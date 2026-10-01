<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateEmployeeProfileRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * The profile's self-description. Not written to the 201 File history: it is
 * how someone describes themselves, not part of the declared record.
 */
class EmployeeProfileController extends Controller
{
    public function update(UpdateEmployeeProfileRequest $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $employee->update($request->safe()->only(['about_me', 'personal_quote', 'interests']));

            // A query-builder update, so the skill's file-history logging
            // does not fire: a level is self-description, not a record change.
            foreach ($request->validated('skills', []) as $row) {
                $employee->skills()->whereKey($row['id'])->update(['level' => $row['level'] ?? null]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated.')]);

        return back();
    }

    /**
     * The self route carries no {employee}; it is always the caller's own.
     */
    public function updateOwn(UpdateEmployeeProfileRequest $request): RedirectResponse
    {
        return $this->update($request, $request->employee());
    }
}
