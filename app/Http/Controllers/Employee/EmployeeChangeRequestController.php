<?php

namespace App\Http\Controllers\Employee;

use App\Enums\ChangeRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEmployeeChangeRequestRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class EmployeeChangeRequestController extends Controller
{
    /**
     * Ask HR to correct something in a submitted 201 File.
     *
     * Staff cannot edit a declared file themselves, so this is the route a
     * correction takes. HR makes the edit; the request is the record of what
     * was asked and by whom.
     */
    public function store(StoreEmployeeChangeRequestRequest $request): RedirectResponse
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('requestFileChange', $employee);

        $data = $request->safe()->except('attachment');
        $data['requested_by'] = $request->user()->id;
        $data['status'] = ChangeRequestStatus::Pending;

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            // Private disk: supporting documents are personal records.
            $data['attachment_path'] = $file->store('change-requests', 'local');
            $data['attachment_name'] = $file->getClientOriginalName();
        }

        $employee->changeRequests()->create($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your request has been sent to HR.'),
        ]);

        return back();
    }
}
