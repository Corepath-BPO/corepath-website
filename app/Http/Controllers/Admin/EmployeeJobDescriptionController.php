<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobDescriptionFileRequest;
use App\Models\Employee;
use App\Support\KpiPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Job descriptions, on a screen of their own.
 *
 * HR writes these one at a time and comes back to them months later, so they
 * get a page rather than a tab buried inside a 201 file. The employee's own
 * Employment tab still shows the finished document; it just no longer expects
 * anyone to write it there.
 */
class EmployeeJobDescriptionController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * Pick a member of staff to write a job description for.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        // Arrived from the dashboard's "Missing job descriptions" tile, which
        // is useless if it drops the reader into the full list of everybody.
        $missingOnly = $request->boolean('missing');

        return Inertia::render('admin/job-descriptions/Index', [
            'employees' => Employee::query()
                ->currentlyEmployed()
                ->with(['user:id,name,photo_path', 'department:id,name', 'position:id,title,job_description', 'pds:id,employee_id,surname,first_name,middle_name,name_extension'])
                ->when($search !== '', fn ($query) => $query->where(fn ($names) => $names
                    ->whereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"))
                    ->orWhere(Employee::displayNameQuery((new Employee)->qualifyColumn('user_id')), 'like', "%{$search}%")))
                ->when($missingOnly, fn ($query) => $query->missingJobDescription())
                ->addSelect(['employee_sort_name' => Employee::displayNameQuery((new Employee)->qualifyColumn('user_id'))])
                ->orderBy('employee_sort_name')
                ->orderBy('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'name' => $employee->displayName(),
                    'photo_path' => $employee->user?->photo_path,
                    'department' => $employee->department?->name,
                    'position' => $employee->position?->title,
                    'has_written' => filled($employee->job_description),
                    'has_file' => filled($employee->job_description_path),
                    'file_name' => $employee->job_description_name,
                    'updated_at' => $employee->updated_at?->diffForHumans(),
                ]),
            'filters' => ['search' => $search, 'missing' => $missingOnly],
            // Current staff throughout, matching the list and the dashboard
            // tile. A job description is written for someone who holds the
            // job; counting the people who used to would leave the page
            // permanently short of a total it can never reach.
            'counts' => [
                'total' => Employee::query()->currentlyEmployed()->count(),
                'documented' => Employee::query()
                    ->currentlyEmployed()
                    ->where(fn ($query) => $query
                        ->whereNotNull('job_description')
                        ->orWhereNotNull('job_description_path'))
                    ->count(),
            ],
        ]);
    }

    /**
     * Write, upload, or replace one employee's job description.
     */
    public function edit(Employee $employee): Response
    {
        $employee->load([
            'user:id,name,email,photo_path',
            'department:id,name',
            'position:id,title,job_description',
            'pds:id,employee_id,surname,first_name,middle_name,name_extension',
        ]);

        return Inertia::render('admin/job-descriptions/Edit', [
            'employee' => [
                'id' => $employee->id,
                'name' => $employee->displayName(),
                'email' => $employee->user?->email,
                'photo_path' => $employee->user?->photo_path,
                'department' => $employee->department?->name,
                'position' => $employee->position?->title,
                'position_id' => $employee->position_id,
                'job_description' => $employee->job_description ?? [],
                'position_has_job_description' => filled($employee->position?->job_description),
                'file' => $employee->job_description_path === null ? null : [
                    'name' => $employee->job_description_name,
                    'uploaded_at' => $employee->job_description_uploaded_at?->diffForHumans(),
                ],
            ],
            // Built by the same payload the 201 file uses. Hand-rolling the
            // shape here shipped a weight as a decimal string, and the list
            // component does arithmetic on it.
            'kpis' => KpiPayload::forPosition($employee->position),
        ]);
    }

    public function upload(StoreJobDescriptionFileRequest $request, Employee $employee): RedirectResponse
    {
        $this->deleteStoredFile($employee);

        $file = $request->file('file');

        $employee->update([
            // The local disk, like every other employee document: a job
            // description names duties and reporting lines, and has no
            // business being publicly reachable.
            'job_description_path' => $file->store('job-descriptions', 'local'),
            'job_description_name' => $file->getClientOriginalName(),
            'job_description_uploaded_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Job description uploaded.')]);

        return back();
    }

    public function download(Employee $employee): StreamedResponse
    {
        abort_if($employee->job_description_path === null, 404);

        return Storage::disk('local')->download(
            $employee->job_description_path,
            $employee->job_description_name ?? 'job-description',
        );
    }

    public function destroyFile(Employee $employee): RedirectResponse
    {
        $this->deleteStoredFile($employee);

        $employee->update([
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
    private function deleteStoredFile(Employee $employee): void
    {
        if ($employee->job_description_path !== null) {
            Storage::disk('local')->delete($employee->job_description_path);
        }
    }
}
