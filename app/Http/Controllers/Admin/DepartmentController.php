<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/departments/Index', [
            'departments' => Department::query()
                ->withCount(['positions', 'employees'])
                ->orderBy('name')
                ->get()
                ->map(fn (Department $department): array => [
                    'id' => $department->id,
                    'name' => $department->name,
                    'description' => $department->description,
                    'is_active' => $department->is_active,
                    'positions_count' => $department->positions_count,
                    'employees_count' => $department->employees_count,
                ]),
        ]);
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        Department::create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Department created.'),
        ]);

        return to_route('admin.departments.index');
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Department updated.'),
        ]);

        return to_route('admin.departments.index');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $department->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Department deleted.'),
        ]);

        return to_route('admin.departments.index');
    }
}
