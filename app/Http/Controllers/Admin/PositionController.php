<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobDescriptionFileRequest;
use App\Http\Requests\StorePositionRequest;
use App\Http\Requests\UpdateJobDescriptionRequest;
use App\Http\Requests\UpdatePositionRequest;
use App\Models\Department;
use App\Models\Position;
use App\Support\KpiPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PositionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/positions/Index', [
            'positions' => Position::query()
                ->with('department:id,name')
                ->withCount('employees')
                ->orderBy('title')
                ->get()
                ->map(fn (Position $position): array => [
                    'id' => $position->id,
                    'title' => $position->title,
                    'description' => $position->description,
                    'is_active' => $position->is_active,
                    'department_id' => $position->department_id,
                    'department_name' => $position->department?->name,
                    'employees_count' => $position->employees_count,
                ]),
            'departments' => Department::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(StorePositionRequest $request): RedirectResponse
    {
        Position::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Position created.'),
        ]);

        return to_route('admin.positions.index');
    }

    public function update(UpdatePositionRequest $request, Position $position): RedirectResponse
    {
        $position->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Position updated.'),
        ]);

        return to_route('admin.positions.index');
    }

    public function editJobDescription(Position $position): Response
    {
        $position->load('department:id,name');

        return Inertia::render('admin/positions/JobDescription', [
            'position' => [
                'id' => $position->id,
                'title' => $position->title,
                'department_name' => $position->department?->name,
            ],
            'jobDescription' => $position->job_description ?? [],
            'file' => $position->job_description_path === null ? null : [
                'name' => $position->job_description_name,
                'uploaded_at' => $position->job_description_uploaded_at?->diffForHumans(),
            ],
            // The KPI section of the document reads these rather than its own
            // rich text, so the description shows the same targets the KPI
            // page defines.
            'kpis' => KpiPayload::forPosition($position),
        ]);
    }

    public function updateJobDescription(UpdateJobDescriptionRequest $request, Position $position): RedirectResponse
    {
        $position->update(['job_description' => $request->validated('job_description')]);

        return back();
    }

    /**
     * Attach the position's job description as a document.
     *
     * Mirrors the employee's own upload: same disk, same types, same ceiling.
     */
    public function uploadJobDescription(StoreJobDescriptionFileRequest $request, Position $position): RedirectResponse
    {
        $this->deleteStoredJobDescription($position);

        $file = $request->file('file');

        $position->update([
            // The local disk: a job description names duties and reporting
            // lines, and has no business being publicly reachable.
            'job_description_path' => $file->store('job-descriptions', 'local'),
            'job_description_name' => $file->getClientOriginalName(),
            'job_description_uploaded_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job description uploaded.')]);

        return back();
    }

    public function downloadJobDescription(Position $position): StreamedResponse
    {
        abort_if($position->job_description_path === null, 404);

        return Storage::disk('local')->download(
            $position->job_description_path,
            $position->job_description_name ?? 'job-description',
        );
    }

    public function destroyJobDescriptionFile(Position $position): RedirectResponse
    {
        $this->deleteStoredJobDescription($position);

        $position->update([
            'job_description_path' => null,
            'job_description_name' => null,
            'job_description_uploaded_at' => null,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Uploaded job description removed.')]);

        return back();
    }

    /**
     * Replacing or removing a file takes the old one with it, so a deleted
     * job description does not linger on disk.
     */
    private function deleteStoredJobDescription(Position $position): void
    {
        if ($position->job_description_path !== null) {
            Storage::disk('local')->delete($position->job_description_path);
        }
    }

    public function destroy(Position $position): RedirectResponse
    {
        $position->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Position deleted.'),
        ]);

        return to_route('admin.positions.index');
    }
}
