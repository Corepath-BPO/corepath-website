<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\EmploymentStatus;
use App\Enums\LeaveCreditType;
use App\Enums\OffenseLevel;
use App\Enums\SalaryChangeType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DisciplinaryRecordController;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateJobDescriptionRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\Account;
use App\Models\Department;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\TimeEntry;
use App\Models\User;
use App\Notifications\StaffWelcomeNotification;
use App\Support\Employee201Pdf;
use App\Support\EmployeeFilePayload;
use App\Support\ImageStorage;
use App\Support\LeaveAccrual;
use App\Support\LeaveCreditPayload;
use App\Support\LeaveLedger;
use App\Support\Timesheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StaffController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/staff/Index', [
            'staff' => Employee::query()
                ->with(['user:id,name,email,photo_path,onboarded_at', 'department:id,name', 'position:id,title'])
                ->get()
                ->sortBy(fn (Employee $employee) => $employee->user->name)
                ->values()
                ->map(fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'name' => $employee->user->name,
                    'email' => $employee->user->email,
                    'photo' => $employee->user->photo_path,
                    'employee_number' => $employee->employee_number,
                    'department_id' => $employee->department_id,
                    'department_name' => $employee->department?->name,
                    'position_id' => $employee->position_id,
                    'position_title' => $employee->position?->title,
                    'phone' => $employee->phone,
                    'hire_date' => $employee->hire_date?->toDateString(),
                    'birthdate' => $employee->birthdate?->toDateString(),
                    'employment_status' => $employee->employment_status->value,
                    'leave_balance' => $employee->leave_balance,
                    'onboarded' => $employee->user->onboarded_at !== null,
                ]),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'positions' => Position::query()->orderBy('title')->get(['id', 'title', 'department_id']),
        ]);
    }

    public function show(Request $request, Employee $employee): Response
    {
        $employee->load(['user:id,name,email,photo_path,onboarded_at,created_at', 'department:id,name', 'position:id,title,job_description']);
        $user = $employee->user;

        return Inertia::render('admin/staff/Show', [
            'staff' => [
                'id' => $employee->id,
                'name' => $user->name,
                'email' => $user->email,
                'photo' => $user->photo_path,
                'employee_number' => $employee->employee_number,
                'department_name' => $employee->department?->name,
                'position_title' => $employee->position?->title,
                'phone' => $employee->phone,
                'hire_date' => $employee->hire_date?->toFormattedDateString(),
                'employment_status' => $employee->employment_status->value,
                'leave_balance' => (float) $employee->leave_balance,
                'onboarded' => $user->onboarded_at !== null,
                'birthdate' => $employee->birthdate?->toFormattedDateString(),
                'gender' => $employee->gender,
                'civil_status' => $employee->civil_status,
                'address' => $employee->address,
                'emergency_contact_name' => $employee->emergency_contact_name,
                'emergency_contact_phone' => $employee->emergency_contact_phone,
                'emergency_contact_relationship' => $employee->emergency_contact_relationship,
                'sss_number' => $employee->sss_number,
                'philhealth_number' => $employee->philhealth_number,
                'pagibig_number' => $employee->pagibig_number,
                'tin' => $employee->tin,
                'job_description' => $employee->job_description ?? [],
                'position_has_job_description' => filled($employee->position?->job_description),
            ],
            'recentAttendance' => $user->timeEntries()
                ->orderByDesc('work_date')
                ->limit(10)
                ->get()
                ->map(fn (TimeEntry $e): array => [
                    'work_date' => $e->work_date->toDateString(),
                    'clock_in_at' => $e->clock_in_at?->format('g:i A'),
                    'clock_out_at' => $e->clock_out_at?->format('g:i A'),
                    'worked_minutes' => $e->worked_minutes,
                ]),
            'leaveRequests' => $user->leaveRequests()
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(fn (LeaveRequest $l): array => [
                    'id' => $l->id,
                    'leave_type_label' => $l->leave_type->label(),
                    'start_date' => $l->start_date->toDateString(),
                    'end_date' => $l->end_date->toDateString(),
                    'days' => $l->days,
                    'status' => $l->status->value,
                    'status_label' => $l->status->label(),
                ]),
            'leaveCredits' => LeaveCreditPayload::forEmployee($employee),
            'leaveCreditTypes' => array_values(array_map(
                fn (LeaveCreditType $type): array => ['value' => $type->value, 'label' => $type->label()],
                array_filter(LeaveCreditType::cases(), fn (LeaveCreditType $type): bool => $type->isManual()),
            )),
            'leavePolicy' => [
                'annual_entitlement' => (float) config('leave.annual_entitlement', 10),
                'monthly_rate' => LeaveAccrual::monthlyRate(),
                'accrued_ytd' => LeaveAccrual::accruedThisYear($employee),
                'pending_accrual' => LeaveAccrual::pendingFor($employee),
                'next_accrual_on' => LeaveAccrual::nextAccrualDate()->toFormattedDateString(),
            ],
            'accounts' => $employee->accounts()
                ->orderByDesc('date_granted')
                ->get()
                ->map(fn (Account $a): array => [
                    'id' => $a->id,
                    'system' => $a->system->label(),
                    'label' => $a->label,
                    'username_or_email' => $a->username_or_email,
                    'date_granted' => $a->date_granted?->toFormattedDateString(),
                    'date_revoked' => $a->date_revoked?->toFormattedDateString(),
                ]),
            'assets' => $employee->issuances()
                ->with(['items.asset'])
                ->latest('issued_date')
                ->latest('id')
                ->get()
                ->flatMap(fn (Issuance $issuance) => $issuance->items->map(fn (IssuanceItem $item): array => [
                    'id' => $item->id,
                    'asset_name' => $item->asset?->name,
                    'serial_number' => $item->asset?->serial_number,
                    'condition' => $item->condition_on_issuance?->label(),
                    'issued_date' => $issuance->issued_date->toFormattedDateString(),
                    'returned_at' => $item->returned_at?->toFormattedDateString(),
                ]))
                ->values(),
            'salaries' => $employee->salaries()->with('recordedBy:id,name')->get()
                ->map(fn (EmployeeSalary $salary): array => [
                    'id' => $salary->id,
                    'effective_date' => $salary->effective_date->toDateString(),
                    'amount' => (float) $salary->amount,
                    'change_type' => $salary->change_type->value,
                    'change_type_label' => $salary->change_type->label(),
                    'note' => $salary->note,
                    'recorded_by' => $salary->recordedBy?->name,
                ]),
            'salaryOptions' => collect(SalaryChangeType::cases())
                ->map(fn (SalaryChangeType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ])
                ->all(),
            'file201' => EmployeeFilePayload::for($employee, true, 'admin'),
            // Read by HR and the employee, and by nobody else. Withheld from
            // an admin who has no HR access rather than merely hidden on
            // screen -- see App\Policies\DisciplinaryRecordPolicy.
            'discipline' => $request->user()->can('create', DisciplinaryRecord::class)
                ? DisciplinaryRecordController::forEmployee($employee)
                : null,
            'disciplineOptions' => [
                'offenses' => $this->enumOptions(DisciplinaryOffense::cases()),
                'levels' => $this->enumOptions(OffenseLevel::cases()),
                'actions' => $this->enumOptions(DisciplinaryAction::cases()),
            ],
        ]);
    }

    /**
     * @param  list<DisciplinaryOffense|OffenseLevel|DisciplinaryAction>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function enumOptions(array $cases): array
    {
        return array_map(
            fn (DisciplinaryOffense|OffenseLevel|DisciplinaryAction $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            $cases,
        );
    }

    public function updateJobDescription(UpdateJobDescriptionRequest $request, Employee $employee): RedirectResponse
    {
        $employee->update(['job_description' => $request->validated('job_description')]);

        return back();
    }

    public function copyJobDescriptionFromPosition(Employee $employee): RedirectResponse
    {
        $template = $employee->position?->job_description;

        abort_if(blank($template), 404, 'This position has no job description template.');

        $employee->update(['job_description' => $template]);

        return back();
    }

    public function pdf(Employee $employee): HttpResponse
    {
        $employee->load(['user:id,name,email,photo_path,created_at', 'department:id,name', 'position:id,title']);

        $pdf = Pdf::loadView('reports/staff', [
            'employee' => $employee,
            'logo' => $this->brandLogo(),
            'photo' => $this->employeePhoto($employee),
        ])->setPaper('a4');

        return $pdf->stream('Employee-'.Str::slug($employee->user->name).'.pdf');
    }

    public function pds201Pdf(Employee $employee): HttpResponse
    {
        return Employee201Pdf::stream($employee);
    }

    public function attendancePdf(Request $request, Employee $employee): HttpResponse
    {
        $employee->load(['user:id,name', 'department:id,name', 'position:id,title']);

        $from = Carbon::parse($request->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->date('to') ?? now())->endOfDay();

        $pdf = Pdf::loadView('reports/timesheet', [
            'sheet' => Timesheet::forUser($employee->user, $from, $to),
            'logo' => $this->brandLogo(),
        ])->setPaper('a4');

        return $pdf->stream('Timesheet-'.Str::slug($employee->user->name).'.pdf');
    }

    private function brandLogo(): ?string
    {
        $path = public_path('logo.png');

        return is_file($path) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path)) : null;
    }

    private function employeePhoto(Employee $employee): ?string
    {
        $photoPath = $employee->user->photo_path;

        if ($photoPath === null) {
            return null;
        }

        $absolute = public_path(ltrim($photoPath, '/'));

        return is_file($absolute) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($absolute)) : null;
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $temporaryPassword = Str::password(12);

        $openingBalance = round((float) ($request->validated('leave_balance') ?? 0), 2);

        $user = DB::transaction(function () use ($request, $temporaryPassword, $openingBalance): User {
            $user = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'password' => Hash::make($temporaryPassword),
                'is_admin' => false,
                'role' => UserRole::Staff->value,
                'must_change_password' => true,
                'onboarded_at' => null,
                'email_verified_at' => now(),
            ]);

            $employee = $user->employee()->create([
                'employee_number' => $request->validated('employee_number'),
                'department_id' => $request->validated('department_id'),
                'position_id' => $request->validated('position_id'),
                'hire_date' => $request->validated('hire_date'),
                'birthdate' => $request->validated('birthdate'),
                'phone' => $request->validated('phone'),
                'employment_status' => EmploymentStatus::Active->value,
                // This is the one path that creates a genuine new hire, so it
                // is where the 201 File declaration is required. Set here
                // rather than as a model default so seeders, imports, and
                // incidental employee records never lock someone out.
                'declaration_required' => true,
                // A new hire certifies as part of joining, so they stay on the
                // 201 File until they do. Existing staff are only prompted.
                'declaration_blocks_app' => true,
                // Opened at zero and credited through the ledger below, so the
                // starting figure is a movement someone can point at rather
                // than a number that was simply there.
                'leave_balance' => 0,
                // Start the accrual clock at the current prorated target so the
                // new hire only earns credits going forward, not retroactively.
                'leave_accrual_year' => now()->year,
                'leave_accrued_ytd' => LeaveAccrual::targetForMonth(now()->month),
            ]);

            if ($openingBalance > 0) {
                LeaveLedger::post(
                    $employee,
                    LeaveCreditType::Opening,
                    $openingBalance,
                    note: __('Starting credits set at onboarding'),
                    recordedBy: $request->user()->id,
                );
            }

            return $user;
        });

        $user->notify(new StaffWelcomeNotification($temporaryPassword));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Staff member added. A welcome email with login details has been sent.'),
        ]);

        return to_route('admin.staff.index');
    }

    public function update(UpdateStaffRequest $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee): void {
            $employee->user->update([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
            ]);

            $status = EmploymentStatus::from($request->validated('employment_status'));

            $employee->update([
                'employee_number' => $request->validated('employee_number'),
                'department_id' => $request->validated('department_id'),
                'position_id' => $request->validated('position_id'),
                'hire_date' => $request->validated('hire_date'),
                'birthdate' => $request->validated('birthdate'),
                'phone' => $request->validated('phone'),
                'employment_status' => $status,
                'separated_on' => $this->separationDate($employee, $status),
            ]);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Staff member updated.'),
        ]);

        return to_route('admin.staff.index');
    }

    /**
     * When a staff member's departure should be dated.
     *
     * Stamped the first time they leave Active and cleared if they are
     * reinstated. An existing date is never overwritten -- editing an
     * inactive employee's phone number would otherwise move their departure
     * to today and silently rewrite the turnover chart.
     */
    private function separationDate(Employee $employee, EmploymentStatus $status): ?Carbon
    {
        if ($status === EmploymentStatus::Active) {
            return null;
        }

        return $employee->separated_on ?? Carbon::today();
    }

    /**
     * Set or replace a staff member's photo.
     *
     * Writes the same users.photo_path the employee sets themselves, so there
     * is one photo rather than two that can disagree. HR needs this because a
     * 201 File belonging to someone who never uploaded one would otherwise
     * print with a placeholder and nobody could fix it.
     */
    public function updatePhoto(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $user = $employee->user;

        abort_if($user === null, SymfonyResponse::HTTP_NOT_FOUND);

        $previous = $user->photo_path;

        $user->update([
            'photo_path' => ImageStorage::storePublicly($request->file('photo'), 'staff-photos'),
        ]);

        ImageStorage::deletePublicly($previous);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photo updated.')]);

        return back();
    }

    /**
     * Remove a staff member's photo, falling back to the initial placeholder.
     */
    public function destroyPhoto(Employee $employee): RedirectResponse
    {
        $user = $employee->user;

        abort_if($user === null, SymfonyResponse::HTTP_NOT_FOUND);

        $previous = $user->photo_path;
        $user->update(['photo_path' => null]);
        ImageStorage::deletePublicly($previous);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Photo removed.')]);

        return back();
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->user->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Staff member removed.'),
        ]);

        return to_route('admin.staff.index');
    }
}
