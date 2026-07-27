<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitEmployeeFileRequest;
use App\Support\Declaration;
use App\Support\Employee201Pdf;
use App\Support\EmployeeFilePayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class My201FileController extends Controller
{
    public function show(Request $request): Response
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return Inertia::render('employee-201/Show', EmployeeFilePayload::for(
            $employee,
            $request->user()->can('update', $employee),
        ));
    }

    /**
     * Accept the declaration and submit the 201 File, which locks it.
     *
     * The acceptance is recorded before the lock is applied so a failure
     * partway through cannot leave a file locked with nothing certifying it.
     */
    public function submit(SubmitEmployeeFileRequest $request): RedirectResponse
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('submitFile', $employee);

        DB::transaction(function () use ($request, $employee): void {
            $employee->declarations()->create([
                'accepted_by' => $request->user()->id,
                'version' => Declaration::VERSION,
                'consents' => $request->validated('consents'),
                'context' => 'onboarding',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'accepted_at' => now(),
            ]);

            $employee->update(['file_submitted_at' => now()]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Your 201 File has been submitted.'),
        ]);

        return to_route('my.pds.show');
    }

    public function pdf(Request $request): HttpResponse
    {
        $employee = $request->user()->employee;

        abort_if($employee === null, SymfonyResponse::HTTP_NOT_FOUND);

        $this->authorize('view', $employee);

        return Employee201Pdf::stream($employee);
    }
}
