<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePositionRequest;
use App\Http\Requests\UpdateJobDescriptionRequest;
use App\Http\Requests\UpdatePositionRequest;
use App\Models\Department;
use App\Models\Position;
use App\Support\KpiPayload;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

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
