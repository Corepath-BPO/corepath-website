<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JobDescriptionFileKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobDescriptionFileRequest;
use App\Models\Employee;
use App\Models\JobDescriptionFile;
use App\Support\JobDescriptionFiles;
use App\Support\KpiPayload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                ->withExists('jobDescriptionFiles')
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
                    'has_file' => $employee->job_description_files_exists,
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
                        ->orWhereHas('jobDescriptionFiles'))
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
            'position.jobDescriptionFiles',
            'pds:id,employee_id,surname,first_name,middle_name,name_extension',
            'jobDescriptionFiles',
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
                'position_has_job_description' => (bool) $employee->position?->hasWrittenJobDescription(),
                'files' => JobDescriptionFiles::payload($employee, JobDescriptionFileKind::Document),
                // Changes to the job made after it was written: listed apart,
                // newest first.
                'addenda' => JobDescriptionFiles::payload($employee, JobDescriptionFileKind::Addendum),
                // The position's documents reach everyone who holds it; shown
                // here read-only, managed on the position's own page.
                'position_files' => $employee->position === null ? [] : JobDescriptionFiles::payload($employee->position),
            ],
            // Built by the same payload the 201 file uses. Hand-rolling the
            // shape here shipped a weight as a decimal string, and the list
            // component does arithmetic on it.
            'kpis' => KpiPayload::forPosition($employee->position),
        ]);
    }

    public function upload(StoreJobDescriptionFileRequest $request, Employee $employee): RedirectResponse
    {
        $files = $request->file('files');

        $kind = $request->kind();

        JobDescriptionFiles::store($employee, $files, $request->user()?->id, $kind);

        Inertia::flash('toast', ['type' => 'success', 'message' => $kind === JobDescriptionFileKind::Addendum
            ? trans_choice('{1} Addendum uploaded.|[2,*] :count addenda uploaded.', count($files))
            : trans_choice('{1} Document uploaded.|[2,*] :count documents uploaded.', count($files))]);

        return back();
    }

    public function download(Employee $employee, JobDescriptionFile $file): StreamedResponse
    {
        return JobDescriptionFiles::download($employee, $file);
    }

    public function preview(Employee $employee, JobDescriptionFile $file): StreamedResponse
    {
        return JobDescriptionFiles::preview($employee, $file);
    }

    public function destroyFile(Employee $employee, JobDescriptionFile $file): RedirectResponse
    {
        JobDescriptionFiles::destroy($employee, $file);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document removed.')]);

        return back();
    }
}
