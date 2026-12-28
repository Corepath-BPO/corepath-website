<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisciplinaryAction;
use App\Enums\DisciplinaryOffense;
use App\Enums\EmploymentStatus;
use App\Enums\EvidenceSource;
use App\Enums\Generation;
use App\Enums\JobDescriptionFileKind;
use App\Enums\LeaveCreditType;
use App\Enums\ProbablePenalty;
use App\Enums\ProbableViolation;
use App\Enums\ReplyOutcome;
use App\Enums\RequestItemKind;
use App\Enums\RestBreak;
use App\Enums\SalaryChangeType;
use App\Enums\SuspensionLength;
use App\Enums\UserRole;
use App\Enums\ViolationType;
use App\Http\Controllers\Admin\KpiReviewController as AdminKpiReviewController;
use App\Http\Controllers\Admin\PerformanceEvaluationController as AdminPerformanceEvaluationController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DisciplinaryRecordController;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateJobDescriptionRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\Account;
use App\Models\AssetRequest;
use App\Models\AssetRequestItem;
use App\Models\Award;
use App\Models\Department;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\KpiReview;
use App\Models\LeaveMonetization;
use App\Models\LeaveRequest;
use App\Models\PerformanceEvaluation;
use App\Models\Position;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use App\Notifications\StaffWelcomeNotification;
use App\Support\DocumentChecklist;
use App\Support\Employee201Pdf;
use App\Support\EmployeeFilePayload;
use App\Support\EmployeeProfile;
use App\Support\ImageStorage;
use App\Support\JobDescriptionFiles;
use App\Support\KpiPayload;
use App\Support\LeaveAccrual;
use App\Support\LeaveCreditPayload;
use App\Support\LeaveLedger;
use App\Support\PublicImage;
use App\Support\ShiftOvertime;
use App\Support\ShiftSchedule;
use App\Support\Timesheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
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
    /**
     * How many attendance and leave rows the detail page opens with.
     */
    private const HISTORY_WINDOW = 10;

    /**
     * The most either list will grow to. Someone with ten years of punches
     * has thousands of rows, and "show more" must not become a way to ask
     * for all of them in one response.
     */
    private const HISTORY_WINDOW_MAX = 500;

    /**
     * The staff list, optionally narrowed to one of the dashboard's queues.
     *
     * The HR dashboard counts staff awaiting a declaration and staff who never
     * signed in, and both tiles land here. Without the filter the reader is
     * handed the whole company and left to work out which three rows the tile
     * meant.
     */
    public function index(Request $request): Response
    {
        $filter = $this->listFilter($request);

        $employees = Employee::query()
            ->with(['user:id,name,email,photo_path,onboarded_at', 'department:id,name', 'position:id,title', 'supervisor:id,name', 'pds:id,employee_id,surname,first_name,middle_name,name_extension,sex,civil_status,religion,citizenship,place_of_birth'])
            ->when($filter === 'awaiting-declaration', fn ($query) => $query->awaitingDeclaration())
            ->when($filter === 'not-onboarded', fn ($query) => $query->notOnboarded())
            ->get()
            ->sortBy(fn (Employee $employee): string => $employee->displayName(), SORT_NATURAL)
            ->values();

        $documents = DocumentChecklist::forEmployees(DocumentChecklist::requiredTypes(), $employees->modelKeys());

        return Inertia::render('admin/staff/Index', [
            'staff' => $employees
                ->map(fn (Employee $employee): array => [
                    ...$this->personalProfile($employee),
                    'id' => $employee->id,
                    'name' => $employee->user->name,
                    'display_name' => $employee->displayName(),
                    'email' => $employee->user->email,
                    'photo' => $employee->user->photo_path,
                    'employee_number' => $employee->employee_number,
                    'department_id' => $employee->department_id,
                    'department_name' => $employee->department?->name,
                    'position_id' => $employee->position_id,
                    'position_title' => $employee->position?->title,
                    'supervisor_id' => $employee->supervisor_id,
                    'supervisor_name' => $employee->supervisor?->name,
                    'phone' => $employee->phone,
                    'hire_date' => $employee->hire_date?->toDateString(),
                    'birthdate' => $employee->birthdate?->toDateString(),
                    'employment_status' => $employee->employment_status->value,
                    'separated_on' => $employee->separated_on?->toDateString(),
                    'leave_balance' => $employee->leave_balance,
                    'onboarded' => $employee->user->onboarded_at !== null,
                    'documents_submitted' => $documents[$employee->id]['submitted'],
                    'documents_applicable' => $documents[$employee->id]['applicable'],
                    'awaiting_declaration' => $employee->declaration_required
                        && ! $employee->hasSubmittedFile(),
                ]),
            'departments' => Department::query()->orderBy('name')->get(['id', 'name']),
            'positions' => Position::query()->orderBy('title')->get(['id', 'title', 'department_id']),
            'supervisors' => $this->supervisorOptions(),
            'filter' => $filter,
        ]);
    }

    /**
     * The personal columns of HR's staff sheet, read from the 201 file.
     *
     * Blank rather than missing when the employee has not filled the file in
     * yet, so the list shows an empty cell instead of failing the page.
     *
     * @return array{age: int|null, generation: string|null, generation_years: string|null, sex: string|null, civil_status: string|null, religion: string|null, citizenship: string|null, place_of_birth: string|null}
     */
    private function personalProfile(Employee $employee): array
    {
        $generation = $employee->birthdate !== null
            ? Generation::fromBirthYear($employee->birthdate->year)
            : null;

        return [
            'age' => $employee->birthdate?->age,
            'generation' => $generation?->label(),
            'generation_years' => $generation?->years(),
            'sex' => $employee->pds?->sex,
            'civil_status' => $employee->pds?->civil_status,
            'religion' => $employee->pds?->religion,
            'citizenship' => $employee->pds?->citizenship,
            'place_of_birth' => $employee->pds?->place_of_birth,
        ];
    }

    /**
     * Which dashboard queue the list is standing in, if any.
     *
     * Anything unrecognised is treated as no filter rather than as an empty
     * list: a mistyped bookmark should show the staff list, not nobody.
     */
    private function listFilter(Request $request): ?string
    {
        $filter = (string) $request->string('filter');

        return in_array($filter, ['awaiting-declaration', 'not-onboarded'], true) ? $filter : null;
    }

    /**
     * Accounts that can be named as someone's supervisor.
     *
     * Anyone with a login, admins included: a team lead who approves leave is
     * often staff, and the owner who signs off for staff placed with a client
     * is an admin. Separated staff are left out -- naming someone who has left
     * as an approver sends applications nowhere.
     *
     * @return list<array{id: int, name: string}>
     */
    private function supervisorOptions(): array
    {
        return User::query()
            ->whereDoesntHave('employee', function ($query): void {
                $query->where('employment_status', '!=', EmploymentStatus::Active);
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }

    public function show(Request $request, Employee $employee): Response
    {
        $employee->load(['user:id,name,email,photo_path,onboarded_at,created_at', 'department:id,name', 'position:id,title,job_description', 'position.jobDescriptionFiles', 'jobDescriptionFiles']);
        $user = $employee->user;

        $attendanceWindow = $this->historyWindow($request, 'attendance');
        $leaveWindow = $this->historyWindow($request, 'leaves');

        // HR narrowing a long record down to the days in question, usually to
        // correct one of them.
        $attendanceFrom = $request->date('attendance_from');
        $attendanceTo = $request->date('attendance_to');
        $attendanceRange = fn ($query) => $query
            ->when($attendanceFrom, fn ($query) => $query->whereDate('work_date', '>=', $attendanceFrom))
            ->when($attendanceTo, fn ($query) => $query->whereDate('work_date', '<=', $attendanceTo));

        $attendance = $user->timeEntries()
            ->tap($attendanceRange)
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->limit($attendanceWindow)
            ->get();

        // Resolved for the page in one pass rather than per row, and read
        // from the schedule in force on each work date -- the same reckoning
        // the attendance screen and the report use, so one employee's
        // lateness cannot be three different numbers on three screens.
        $attendanceVariance = ShiftSchedule::varianceFor($attendance);
        $attendanceOvertime = ShiftOvertime::forEntries($attendance);

        return Inertia::render('admin/staff/Show', [
            'staff' => [
                'id' => $employee->id,
                'name' => $user->name,
                'email' => $user->email,
                'photo' => $user->photo_path,
                'employee_number' => $employee->employee_number,
                'department_name' => $employee->department?->name,
                'position_title' => $employee->position?->title,
                // Where the KPI section links to. Null for someone between
                // roles, and the link is then not offered.
                'position_id' => $employee->position_id,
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
                'position_has_job_description' => (bool) $employee->position?->hasWrittenJobDescription(),
                // Written on the job descriptions screen; shown here so the
                // Employment tab is the whole picture in one place.
                'job_description_files' => JobDescriptionFiles::payload($employee, JobDescriptionFileKind::Document),
                'job_description_addenda' => JobDescriptionFiles::payload($employee, JobDescriptionFileKind::Addendum),
                // Shared by everyone who holds the position; managed on the
                // position's own page.
                'position_job_description_files' => $employee->position === null ? [] : JobDescriptionFiles::payload($employee->position),
            ],
            // Read from the position, not the person: everyone in a role is
            // measured the same way. Empty for someone between roles.
            'kpis' => KpiPayload::forPosition($employee->position),
            'recentAttendance' => $attendance
                ->map(fn (TimeEntry $e): array => [
                    // Keyed on in the list. A second shift on the same day is
                    // its own row, so the date alone is not unique.
                    'id' => $e->id,
                    'work_date' => $e->work_date->toDateString(),
                    'end_date' => $e->endDate(),
                    'clock_in_at' => $e->clock_in_at?->format('g:i A'),
                    'meal_break' => $e->mealBreakSpan(),
                    'morning_break' => $e->restBreakSpan(RestBreak::Morning),
                    'afternoon_break' => $e->restBreakSpan(RestBreak::Afternoon),
                    'clock_out_at' => $e->clock_out_at?->format('g:i A'),
                    'worked_minutes' => $e->worked_minutes,
                    // Dates and 24-hour times for the edit form.
                    ...$e->editorValues(),
                    // Null on a day with no shift assigned, which the table
                    // says out loud rather than printing zeros.
                    'schedule' => ($attendanceVariance[$e->id] ?? null)?->toArray(),
                    'overtime' => $attendanceOvertime[$e->id] ?? null,
                ]),
            'attendanceTotal' => $user->timeEntries()->tap($attendanceRange)->count(),
            'attendanceRange' => [
                'from' => $attendanceFrom?->toDateString() ?? '',
                'to' => $attendanceTo?->toDateString() ?? '',
            ],
            'leaveRequests' => $user->leaveRequests()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit($leaveWindow)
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
            'leaveRequestsTotal' => $user->leaveRequests()->count(),
            // Cash-outs move the same balance the credit ledger reports, so
            // they belong beside it rather than only on the HR queue page.
            'leaveMonetizations' => $user->leaveMonetizations()
                ->with('reviewer:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (LeaveMonetization $m): array => [
                    'id' => $m->id,
                    'days' => (float) $m->days,
                    'reason' => $m->reason,
                    'status' => $m->status->value,
                    'status_label' => $m->status->label(),
                    'requested_on' => $m->created_at->toFormattedDateString(),
                    'reviewed_at' => $m->reviewed_at?->toFormattedDateString(),
                    'reviewed_by' => $m->reviewer?->name,
                    'review_note' => $m->review_note,
                    'leave_balance_after' => $m->leave_balance_after === null
                        ? null
                        : (float) $m->leave_balance_after,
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
            // What they asked for, next to what they were actually given. A
            // rejected or still-pending request leaves no issuance behind, so
            // the equipment table alone cannot answer "did they ask for one".
            'assetRequests' => $employee->assetRequests()
                ->with(['items', 'reviewedBy:id,name'])
                ->latest('id')
                ->get()
                ->map(fn (AssetRequest $assetRequest): array => [
                    'id' => $assetRequest->id,
                    'summary' => $assetRequest->items
                        ->map(fn (AssetRequestItem $item): string => $item->kind === RequestItemKind::Asset
                            ? ($item->asset_type?->label() ?? '')
                            : ($item->account_system?->label() ?? ''))
                        ->filter()
                        ->implode(', '),
                    'note' => $assetRequest->note,
                    'status' => $assetRequest->status->value,
                    'status_label' => $assetRequest->status->label(),
                    'submitted_at' => $assetRequest->created_at->toFormattedDateString(),
                    'reviewed_at' => $assetRequest->reviewed_at?->toFormattedDateString(),
                    'reviewed_by' => $assetRequest->reviewedBy?->name,
                    'decision_reason' => $assetRequest->decision_reason,
                ]),
            // The Profile tab: a summary built from the 201 File, the same
            // payload the profile PDF prints.
            'profile' => EmployeeProfile::for($employee),
            // Internal-only recognitions included: HR is looking at the person,
            // not at the public wall.
            'awards' => $employee->awards()
                ->get()
                ->map(fn (Award $award): array => [
                    'id' => $award->id,
                    'title' => $award->title(),
                    'period' => $award->periodLabel(),
                    'citation' => $award->citation,
                    'status_label' => $award->statusLabel(),
                    'is_published' => $award->is_published,
                ]),
            // The schedule history, newest change first. Dated rows rather
            // than one editable field: the old row is what every day already
            // worked was judged against.
            'shiftAssignments' => $employee->shiftAssignments()->with('workShift')->get()
                ->map(fn (WorkShiftAssignment $assignment): array => [
                    'id' => $assignment->id,
                    'effective_from' => $assignment->effective_from->toDateString(),
                    'shift_name' => $assignment->workShift?->name,
                    'shift_window' => $assignment->workShift?->window(),
                    'break_minutes' => $assignment->workShift?->break_minutes,
                    'is_active' => $assignment->workShift?->is_active ?? false,
                ]),
            // Live shifts only: a retired one stays resolvable for the days
            // it already judged, but nobody new is put on it.
            'shiftOptions' => WorkShift::query()->active()->orderBy('starts_at')->orderBy('name')->get()
                ->map(fn (WorkShift $shift): array => [
                    'value' => (string) $shift->id,
                    'label' => $shift->name.' · '.$shift->window(),
                ])
                ->all(),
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
            // Managed here by HR. Supervisors and other admins reach the same
            // records from the team discipline screen -- see
            // App\Policies\DisciplinaryRecordPolicy.
            'discipline' => $request->user()->can('manage', DisciplinaryRecord::class)
                ? DisciplinaryRecordController::forEmployee($employee, $request->user())
                : null,
            // Read by HR and the employee, and by nobody else -- withheld from
            // an admin with no HR access rather than merely hidden on screen.
            // See App\Policies\KpiReviewPolicy.
            'kpiReviews' => $request->user()->can('create', KpiReview::class)
                ? AdminKpiReviewController::forEmployee($employee)
                : null,
            // Same rule as the KPI reviews and discipline: withheld from an
            // admin with no HR access, not merely hidden on screen.
            'evaluations' => $request->user()->can('create', PerformanceEvaluation::class)
                ? AdminPerformanceEvaluationController::forEmployee($employee)
                : null,
            'disciplineOptions' => [
                'offenses' => $this->enumOptions(DisciplinaryOffense::cases()),
                'actions' => $this->enumOptions(DisciplinaryAction::cases()),
                'suspension_lengths' => $this->enumOptions(SuspensionLength::cases()),
                'evidence_sources' => $this->enumOptions(EvidenceSource::cases()),
                'probable_violations' => $this->enumOptions(ProbableViolation::cases()),
                'violation_types' => $this->enumOptions(ViolationType::cases()),
                'probable_penalties' => $this->enumOptions(ProbablePenalty::cases()),
                'next_control_number' => DisciplinaryRecord::nextControlNumber(now()),
                'cc_emails' => config('discipline.cc_emails'),
                'expectations' => DisciplinaryAction::defaultExpectations(),
                'outcomes' => array_map(
                    fn (ReplyOutcome $outcome): array => ['value' => $outcome->value, 'label' => $outcome->label()],
                    ReplyOutcome::cases(),
                ),
            ],
        ]);
    }

    /**
     * How many rows of a history list to send.
     *
     * The page opens on a short window and asks for a longer one in place, so
     * the request is clamped rather than trusted: the query string is the
     * only thing deciding how much of a ten-year punch history to load.
     */
    private function historyWindow(Request $request, string $key): int
    {
        return max(
            self::HISTORY_WINDOW,
            min($request->integer($key, self::HISTORY_WINDOW), self::HISTORY_WINDOW_MAX),
        );
    }

    /**
     * @param  list<DisciplinaryOffense|DisciplinaryAction|SuspensionLength|EvidenceSource|ProbableViolation|ProbablePenalty|ViolationType>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function enumOptions(array $cases): array
    {
        return array_map(
            fn (DisciplinaryOffense|DisciplinaryAction|SuspensionLength|EvidenceSource|ProbableViolation|ProbablePenalty|ViolationType $case): array => [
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
        $template = $employee->position?->writtenJobDescriptionSections() ?? [];

        abort_if($template === [], 404, 'This position has no job description template.');

        // Section by section: the template replaces what it has written and
        // leaves the employee's other sections as they were.
        $sections = collect($employee->job_description ?? [])
            ->keyBy(fn (array $section): string => mb_strtolower(trim($section['title'])));

        foreach ($template as $section) {
            $sections->put(mb_strtolower(trim($section['title'])), $section);
        }

        $employee->update(['job_description' => $sections->values()->all()]);

        return back();
    }

    /**
     * The staff summary as a five-page PDF: personal details, education,
     * work experience, trainings and certificates, achievements.
     */
    public function pdf(Employee $employee): HttpResponse
    {
        return Pdf::loadView('reports.profile', [
            'profile' => EmployeeProfile::for($employee),
            'photo' => PublicImage::dataUri($employee->user?->photo_path),
        ])->setPaper('a4')->stream('Employee-Profile-'.Str::slug($employee->displayName()).'.pdf');
    }

    public function pds201Pdf(Employee $employee): HttpResponse
    {
        return Employee201Pdf::stream($employee);
    }

    public function attendancePdf(Request $request, Employee $employee): HttpResponse
    {
        $employee->load(['user:id,name', 'department:id,name', 'position:id,title', 'pds:id,employee_id,surname,first_name,middle_name,name_extension']);

        $from = Carbon::parse($request->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->date('to') ?? now())->endOfDay();

        $pdf = Pdf::loadView('reports/timesheet', [
            'sheet' => Timesheet::forUser($employee->user, $from, $to),
            'logo' => $this->brandLogo(),
        ])->setPaper('a4');

        return $pdf->stream('Timesheet-'.Str::slug($employee->displayName()).'.pdf');
    }

    private function brandLogo(): ?string
    {
        $path = public_path('logo.png');

        return is_file($path) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($path)) : null;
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
                'supervisor_id' => $request->validated('supervisor_id'),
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
                // Start the accrual clock at the target for the months already
                // gone so the new hire only earns credits going forward, not
                // retroactively.
                'leave_accrual_year' => LeaveAccrual::currentPeriod()->year,
                'leave_accrued_ytd' => LeaveAccrual::targetForMonth(LeaveAccrual::currentPeriod()->month),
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
                'supervisor_id' => $request->validated('supervisor_id'),
                'hire_date' => $request->validated('hire_date'),
                'birthdate' => $request->validated('birthdate'),
                'phone' => $request->validated('phone'),
                'employment_status' => $status,
                'separated_on' => $this->separationDate(
                    $employee,
                    $status,
                    $request->validated('separated_on'),
                ),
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
     * What HR types wins, because the last day worked and the day the record
     * was updated are rarely the same: a departure entered a fortnight late
     * would otherwise be charted in the quarter the form was submitted, and
     * the turnover chart would date departures by HR's admin, not by the
     * employee's last day.
     *
     * Left blank, it falls back to the date already on file and then to
     * today, so nothing that submits no date -- an older form, a status
     * changed in passing -- loses the stamp it used to get. An existing date
     * is still never overwritten by that fallback: editing an inactive
     * employee's phone number must not move their departure to today.
     *
     * Cleared if they are reinstated.
     *
     * Typed against CarbonInterface: the app runs on CarbonImmutable, so the
     * already-separated branch hands back the cast attribute rather than a
     * mutable Carbon.
     */
    private function separationDate(Employee $employee, EmploymentStatus $status, ?string $separatedOn): ?CarbonInterface
    {
        if ($status === EmploymentStatus::Active) {
            return null;
        }

        if ($separatedOn !== null) {
            return CarbonImmutable::parse($separatedOn)->startOfDay();
        }

        return $employee->separated_on ?? CarbonImmutable::today();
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

    /**
     * Take someone off the staff list without touching their account.
     *
     * The only removal this screen offers. It used to sit beside a Remove
     * action that deleted the user outright, cascading away the employee row,
     * their leave ledger and everything hanging off the account -- with no
     * soft delete to undo it. On 2026-09-01 somebody used it meaning this,
     * and the account came back only because MySQL's binlog still held the
     * row. Deleting an account is a real thing to want, rarely, and it lives
     * on /admin/users where it reads as what it is.
     *
     * This is for the ordinary mistake: the account is correct and the
     * employee record is not -- a director added through the staff screen
     * when /admin/users was the door they should have come through.
     *
     * A user with no employee record is an ordinary state here, not a broken
     * one: it is how every account created under /admin/users exists. The 201
     * File answers 404 for them and the certification prompt stays off.
     *
     * Their login, their admin access, and everything they authored or
     * approved are untouched -- those hang off the user, not the employee.
     * Anyone they supervise keeps them as supervisor for the same reason:
     * employees.supervisor_id names a user.
     */
    public function destroyEmployment(Employee $employee): RedirectResponse
    {
        $name = $employee->user?->name;

        $employee->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $name === null
                ? __('Employee record removed. The account was kept.')
                : __(':name was removed from the staff list. Their account was kept.', ['name' => $name]),
        ]);

        return to_route('admin.staff.index');
    }
}
