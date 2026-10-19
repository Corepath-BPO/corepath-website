<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobDescriptionFileRequest;
use App\Http\Requests\StorePositionRequest;
use App\Http\Requests\UpdateJobDescriptionRequest;
use App\Http\Requests\UpdatePositionRequest;
use App\Models\Department;
use App\Models\JobDescriptionFile;
use App\Models\Position;
use App\Support\JobDescriptionFiles;
use App\Support\KpiPayload;
use Illuminate\Http\RedirectResponse;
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
        $position->load(['department:id,name', 'jobDescriptionFiles']);

        return Inertia::render('admin/positions/JobDescription', [
            'position' => [
                'id' => $position->id,
                'title' => $position->title,
                'department_name' => $position->department?->name,
            ],
            'jobDescription' => $position->job_description ?? [],
            'files' => JobDescriptionFiles::payload($position),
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
     * File documents with the position's job description. Everyone in the
     * position sees them on their own job description.
     */
    public function uploadJobDescription(StoreJobDescriptionFileRequest $request, Position $position): RedirectResponse
    {
        $files = $request->file('files');

        JobDescriptionFiles::store($position, $files, $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('{1} Document uploaded.|[2,*] :count documents uploaded.', count($files))]);

        return back();
    }

    public function downloadJobDescription(Position $position, JobDescriptionFile $file): StreamedResponse
    {
        return JobDescriptionFiles::download($position, $file);
    }

    public function previewJobDescription(Position $position, JobDescriptionFile $file): StreamedResponse
    {
        return JobDescriptionFiles::preview($position, $file);
    }

    public function destroyJobDescriptionFile(Position $position, JobDescriptionFile $file): RedirectResponse
    {
        JobDescriptionFiles::destroy($position, $file);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document removed.')]);

        return back();
    }

    public function destroy(Position $position): RedirectResponse
    {
        // No foreign key reaches a polymorphic owner, so its documents (and
        // their files on disk) go explicitly.
        $position->jobDescriptionFiles->each->delete();
        $position->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Position deleted.'),
        ]);

        return to_route('admin.positions.index');
    }
}
