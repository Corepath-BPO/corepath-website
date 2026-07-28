<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChangeRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\EmployeeChangeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class EmployeeChangeRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->value() ?: ChangeRequestStatus::Pending->value;

        return Inertia::render('admin/change-requests/Index', [
            'filters' => ['status' => $status],
            'statuses' => collect(ChangeRequestStatus::cases())
                ->map(fn (ChangeRequestStatus $case): array => [
                    'value' => $case->value,
                    'label' => $case->label(),
                ])
                ->all(),
            'pendingCount' => EmployeeChangeRequest::query()->pending()->count(),
            'requests' => EmployeeChangeRequest::query()
                ->with(['employee.user:id,name,photo_path', 'requestedBy:id,name', 'reviewedBy:id,name'])
                ->where('status', $status)
                ->latest()
                ->paginate(20)
                ->through(fn (EmployeeChangeRequest $changeRequest): array => [
                    'id' => $changeRequest->id,
                    'employeeId' => $changeRequest->employee_id,
                    'employeeName' => $changeRequest->employee?->user?->name,
                    'employeePhoto' => $changeRequest->employee?->user?->photo_path,
                    'requestedBy' => $changeRequest->requestedBy?->name,
                    'section' => $changeRequest->section,
                    'body' => $changeRequest->body,
                    'hasAttachment' => $changeRequest->attachment_path !== null,
                    'attachmentName' => $changeRequest->attachment_name,
                    'status' => $changeRequest->status->value,
                    'statusLabel' => $changeRequest->status->label(),
                    'reviewedBy' => $changeRequest->reviewedBy?->name,
                    'reviewedAt' => $changeRequest->reviewed_at?->diffForHumans(),
                    'reviewNote' => $changeRequest->review_note,
                    'createdAt' => $changeRequest->created_at?->diffForHumans(),
                ]),
        ]);
    }

    /**
     * Record what HR did about a request.
     *
     * This does not touch the 201 File. HR edits the file directly on the
     * staff screen; marking the request resolved is a separate, deliberate
     * act, so a request can never silently imply a change that was not made.
     */
    public function update(Request $request, EmployeeChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(ChangeRequestStatus::class)],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $changeRequest->update([
            ...$validated,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Request updated.'),
        ]);

        return back();
    }

    public function attachment(EmployeeChangeRequest $changeRequest): SymfonyResponse
    {
        abort_if($changeRequest->attachment_path === null, SymfonyResponse::HTTP_NOT_FOUND);
        abort_unless(Storage::disk('local')->exists($changeRequest->attachment_path), SymfonyResponse::HTTP_NOT_FOUND);

        return Storage::disk('local')->download(
            $changeRequest->attachment_path,
            $changeRequest->attachment_name ?? 'attachment',
        );
    }
}
