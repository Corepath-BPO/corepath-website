<?php

namespace App\Http\Controllers\Employee;

use App\Enums\JobDescriptionFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitEmployeeFileRequest;
use App\Models\EmployeeSalary;
use App\Support\Declaration;
use App\Support\Employee201Pdf;
use App\Support\EmployeeFilePayload;
use App\Support\EvaluationPayload;
use App\Support\JobDescriptionFiles;
use App\Support\KpiPayload;
use App\Support\KpiReviewPayload;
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

        $employee->loadMissing(['department:id,name', 'position:id,title', 'position.jobDescriptionFiles', 'jobDescriptionFiles']);

        return Inertia::render('employee-201/Show', [
            ...EmployeeFilePayload::for(
                $employee,
                $request->user()->can('update', $employee),
            ),
            // Read-only throughout. Employment facts are HR-owned, and staff
            // raise corrections through the change-request flow rather than
            // editing them here.
            'employment' => [
                ['label' => 'Employee ID', 'value' => $employee->employee_number],
                ['label' => 'Position', 'value' => $employee->position?->title],
                ['label' => 'Department', 'value' => $employee->department?->name],
                ['label' => 'Hire Date', 'value' => $employee->hire_date?->toFormattedDateString()],
                ['label' => 'Phone', 'value' => $employee->phone],
            ],
            'jobDescription' => $employee->job_description ?? [],
            // The documents HR filed with it: the signed copy, an addendum,
            // SOPs. Their own, then the ones shared by everyone in the
            // position. A job description they cannot open is not one they
            // can be held to.
            'jobDescriptionFiles' => JobDescriptionFiles::ownPayload($employee, JobDescriptionFileKind::Document),
            'jobDescriptionAddenda' => JobDescriptionFiles::ownPayload($employee, JobDescriptionFileKind::Addendum),
            'positionJobDescriptionFiles' => $employee->position === null ? [] : JobDescriptionFiles::ownPayload($employee->position),
            // What they are measured on, read from their position. Written by
            // HR and read here -- the whole reason for writing them down is
            // that the person being measured can see them.
            'kpis' => KpiPayload::forPosition($employee->position),
            // Their own reviews. A draft's HR ratings are absent from this
            // payload -- see App\Support\KpiReviewPayload.
            'kpiReviews' => KpiReviewPayload::forEmployee($employee, false),
            // Their own appraisals. A draft's HR ratings, scores and
            // recommendation are absent -- see App\Support\EvaluationPayload.
            'evaluations' => EvaluationPayload::forEmployee($employee, false),
            // Their own pay only -- scoped to this employee, never anyone else.
            'salaries' => $employee->salaries()->get()
                ->map(fn (EmployeeSalary $salary): array => [
                    'id' => $salary->id,
                    'effective_date' => $salary->effective_date->toDateString(),
                    'amount' => (float) $salary->amount,
                    'change_type' => $salary->change_type->value,
                    'change_type_label' => $salary->change_type->label(),
                    'note' => $salary->note,
                    'recorded_by' => null,
                ]),
        ]);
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
