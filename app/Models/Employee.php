<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use Carbon\CarbonInterface;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'employee_number',
    'department_id',
    'position_id',
    'supervisor_id',
    'job_description',
    'job_description_path',
    'job_description_name',
    'job_description_uploaded_at',
    'hire_date',
    'phone',
    'employment_status',
    'separated_on',
    'file_submitted_at',
    'declaration_required',
    'declaration_blocks_app',
    'leave_balance',
    'leave_accrued_ytd',
    'leave_accrual_year',
    'birthdate',
    'gender',
    'civil_status',
    'address',
    'emergency_contact_name',
    'emergency_contact_phone',
    'emergency_contact_relationship',
    'sss_number',
    'philhealth_number',
    'pagibig_number',
    'tin',
])]
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory;

    /**
     * Defaults applied to new instances.
     *
     * declaration_required is set here as well as on the column: a model
     * created through the factory is not refreshed from the database, so
     * relying on the column default alone leaves the attribute null in memory
     * and every permission check reading it silently fails closed.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        // Defaults off. Requiring a declaration is a property of being newly
        // onboarded, set deliberately when staff are invited -- not something
        // a seeder, an import, or an incidental employee record should switch
        // on, since it locks the person out of the app until they certify.
        'declaration_required' => false,
        'declaration_blocks_app' => false,
    ];

    protected static function booted(): void
    {
        // Rows hanging off an employee are cleared by the database, and the
        // database never loads a model -- so the deleting hooks that unlink a
        // file from the private disk are never reached, and the file outlives
        // the record forever.
        //
        // The three that own a file are therefore deleted here, through
        // Eloquent, so their own cleanup runs before the cascade takes the
        // rest. Everything else is data only and is left to the cascade.
        static::deleting(function (Employee $employee): void {
            $employee->documents()->get()->each->delete();
            $employee->changeRequests()->get()->each->delete();
            $employee->disciplinaryRecords()->with('attachments')->get()
                ->each(fn (DisciplinaryRecord $record) => $record->attachments->each->delete());
        });

        // The birthdate lives in two places: here, where HR set it, and on the
        // 201 File, which is seeded from here once and then edited on its own.
        // Left alone the two drift, and whichever page you are not looking at
        // shows the old date. Writing one writes the other.
        static::saved(function (Employee $employee): void {
            if (! $employee->wasChanged('birthdate')) {
                return;
            }

            $pds = $employee->pds;
            $incoming = $employee->birthdate?->toDateString();

            // Only an existing file is touched. Creating one as a side effect
            // of saving an employee would hand people a 201 File they never
            // started. Compared as strings so a null on either side is just a
            // value, and so the write stops after one hop.
            if ($pds !== null && $pds->date_of_birth?->toDateString() !== $incoming) {
                $pds->update(['date_of_birth' => $incoming]);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hire_date' => 'date:Y-m-d',
            'separated_on' => 'date:Y-m-d',
            'birthdate' => 'date:Y-m-d',
            'file_submitted_at' => 'datetime',
            'declaration_required' => 'boolean',
            'declaration_blocks_app' => 'boolean',
            'job_description' => 'array',
            'job_description_uploaded_at' => 'datetime',
            'employment_status' => EmploymentStatus::class,
            'leave_balance' => 'float',
            'leave_accrued_ytd' => 'float',
            'leave_accrual_year' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Position, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * The account that approves this staff member's leave.
     *
     * Null for staff placed with a client, who have no supervisor inside
     * CorePath. Their applications go to the admins instead.
     *
     * @return BelongsTo<User, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * @return HasMany<Issuance, $this>
     */
    public function issuances(): HasMany
    {
        return $this->hasMany(Issuance::class);
    }

    /**
     * @return HasMany<Account, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /**
     * @return HasMany<AssetRequest, $this>
     */
    public function assetRequests(): HasMany
    {
        return $this->hasMany(AssetRequest::class);
    }

    /**
     * Whole years of completed service since the hire date, or null when unknown.
     */
    public function yearsOfService(): ?int
    {
        if ($this->hire_date === null) {
            return null;
        }

        return (int) $this->hire_date->diffInYears(now());
    }

    /**
     * A human-readable length of service, e.g. "2 years 3 months", or null when unknown.
     */
    public function tenureForHumans(): ?string
    {
        if ($this->hire_date === null) {
            return null;
        }

        return $this->hire_date->diffForHumans(now(), [
            'parts' => 2,
            'syntax' => CarbonInterface::DIFF_ABSOLUTE,
        ]);
    }

    /**
     * Documents filed with this job description: the signed copy, SOPs.
     *
     * @return MorphMany<JobDescriptionFile, $this>
     */
    public function jobDescriptionFiles(): MorphMany
    {
        return $this->morphMany(JobDescriptionFile::class, 'owner')->orderBy('id');
    }

    /**
     * @return HasOne<EmployeePds, $this>
     */
    public function pds(): HasOne
    {
        return $this->hasOne(EmployeePds::class);
    }

    /**
     * @return HasMany<EmployeeEducation, $this>
     */
    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class);
    }

    /**
     * @return HasMany<EmployeeWorkExperience, $this>
     */
    public function workExperiences(): HasMany
    {
        return $this->hasMany(EmployeeWorkExperience::class);
    }

    /**
     * @return HasMany<EmployeeTraining, $this>
     */
    public function trainings(): HasMany
    {
        return $this->hasMany(EmployeeTraining::class);
    }

    /**
     * @return HasMany<EmployeeEligibility, $this>
     */
    public function eligibilities(): HasMany
    {
        return $this->hasMany(EmployeeEligibility::class);
    }

    /**
     * @return HasMany<EmployeeVoluntaryWork, $this>
     */
    public function voluntaryWorks(): HasMany
    {
        return $this->hasMany(EmployeeVoluntaryWork::class);
    }

    /**
     * @return HasMany<EmployeeChild, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(EmployeeChild::class);
    }

    /**
     * The schedules this employee has been on, newest change first.
     *
     * @return HasMany<WorkShiftAssignment, $this>
     */
    public function shiftAssignments(): HasMany
    {
        return $this->hasMany(WorkShiftAssignment::class)->orderByDesc('effective_from')->orderByDesc('id');
    }

    /**
     * The shift in force on the given date, or null if none was yet assigned.
     *
     * The latest assignment dated on or before the day -- never the current
     * one. An employee moved from a 9 PM to a 10 PM shift in November was
     * still due at 9 PM every day in October, and a report that says
     * otherwise rewrites lateness that has already been acted on.
     */
    public function shiftOn(string $date): ?WorkShift
    {
        return $this->shiftAssignments
            ->filter(fn (WorkShiftAssignment $assignment): bool => $assignment->effective_from->toDateString() <= $date)
            ->sortByDesc(fn (WorkShiftAssignment $assignment): string => $assignment->effective_from->toDateString())
            ->first()
            ?->workShift;
    }

    /**
     * Salary history, newest first.
     *
     * @return HasMany<EmployeeSalary, $this>
     */
    public function salaries(): HasMany
    {
        return $this->hasMany(EmployeeSalary::class)->orderByDesc('effective_date')->orderByDesc('id');
    }

    /**
     * Disciplinary records, newest incident first.
     *
     * Read by the employee and by HR, and by nobody else -- see
     * App\Policies\DisciplinaryRecordPolicy before exposing these anywhere new.
     *
     * @return HasMany<DisciplinaryRecord, $this>
     */
    public function disciplinaryRecords(): HasMany
    {
        return $this->hasMany(DisciplinaryRecord::class)->inFileOrder();
    }

    /**
     * Monthly KPI reviews, newest month first.
     *
     * Read by HR and the employee, and by nobody else -- see
     * App\Policies\KpiReviewPolicy before exposing these anywhere new.
     *
     * @return HasMany<KpiReview, $this>
     */
    public function kpiReviews(): HasMany
    {
        return $this->hasMany(KpiReview::class)->inReviewOrder();
    }

    /**
     * Semi-annual performance appraisals, newest half first.
     *
     * Read by HR and the employee, and by nobody else -- see
     * App\Policies\PerformanceEvaluationPolicy before exposing these anywhere new.
     *
     * @return HasMany<PerformanceEvaluation, $this>
     */
    public function performanceEvaluations(): HasMany
    {
        return $this->hasMany(PerformanceEvaluation::class)->inAppraisalOrder();
    }

    /**
     * Recognitions given to this employee, newest first.
     *
     * Includes the internal-only ones. Publication decides what the public
     * Wall of Fame shows, not whether the award happened -- HR still needs to
     * see an unpublished recognition when they look someone up.
     *
     * @return HasMany<Award, $this>
     */
    public function awards(): HasMany
    {
        return $this->hasMany(Award::class)->inWallOrder();
    }

    /**
     * The salary in force today: the latest row not dated in the future.
     *
     * A future-dated raise is recorded ahead of time but must not be reported
     * as current pay until it takes effect.
     */
    public function currentSalary(): ?EmployeeSalary
    {
        return $this->salaries()
            ->whereDate('effective_date', '<=', now())
            ->first();
    }

    /**
     * The leave credit ledger, newest first.
     *
     * Ordered by effective date rather than by id: a late-entered accrual for
     * February belongs in February, not at the top of the list.
     *
     * @return HasMany<LeaveCredit, $this>
     */
    public function leaveCredits(): HasMany
    {
        return $this->hasMany(LeaveCredit::class)->orderByDesc('effective_date')->orderByDesc('id');
    }

    /**
     * @return HasMany<EmployeeReference, $this>
     */
    public function references(): HasMany
    {
        return $this->hasMany(EmployeeReference::class);
    }

    /**
     * @return HasMany<EmployeeSkill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(EmployeeSkill::class);
    }

    /**
     * @return HasMany<EmployeeDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    /**
     * @return HasMany<EmployeeDocumentMark, $this>
     */
    public function documentMarks(): HasMany
    {
        return $this->hasMany(EmployeeDocumentMark::class);
    }

    /**
     * Every acceptance of the 201 File declaration, newest first.
     *
     * @return HasMany<EmployeeDeclaration, $this>
     */
    public function declarations(): HasMany
    {
        return $this->hasMany(EmployeeDeclaration::class)->latest('accepted_at');
    }

    /**
     * Audit history for the 201 File, newest first.
     *
     * @return HasMany<EmployeeFileLog, $this>
     */
    public function fileLogs(): HasMany
    {
        return $this->hasMany(EmployeeFileLog::class)->latest();
    }

    /**
     * Requests from this employee to have their 201 File corrected.
     *
     * @return HasMany<EmployeeChangeRequest, $this>
     */
    public function changeRequests(): HasMany
    {
        return $this->hasMany(EmployeeChangeRequest::class)->latest();
    }

    /**
     * Whether this employee may still edit their own 201 File.
     *
     * True only while a new hire is filling it in through onboarding. Staff
     * who joined before the declaration shipped are exempt from certifying but
     * are still read-only -- corrections go through a change request either
     * way.
     */
    public function ownerCanEditFile(): bool
    {
        return $this->declaration_required && ! $this->hasSubmittedFile();
    }

    /**
     * The people who work here now.
     *
     * Every headcount, queue and roster is about them. An employee row is
     * never deleted -- a resignation is a status, not a removal -- so a query
     * that forgets this counts everyone the company has ever hired.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeCurrentlyEmployed(Builder $query): void
    {
        $query->where('employment_status', EmploymentStatus::Active->value);
    }

    /**
     * Nobody has said what this person is accountable for.
     *
     * Neither written out nor uploaded. Defined once here because the HR
     * dashboard counts these and the job descriptions page lists them: a count
     * that disagrees with the list it links to is worse than no count.
     *
     * Scoped to current staff, as all three queues below are: a job
     * description for someone who left is work nobody will ever do, and a
     * queue that cannot be emptied stops being read.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeMissingJobDescription(Builder $query): void
    {
        $query->currentlyEmployed()
            ->whereNull('job_description')
            ->whereDoesntHave('jobDescriptionFiles');
    }

    /**
     * Asked to declare their 201 File and still have not.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeAwaitingDeclaration(Builder $query): void
    {
        $query->currentlyEmployed()
            ->where('declaration_required', true)
            ->whereNull('file_submitted_at');
    }

    /**
     * An account was created for them and never signed in.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeNotOnboarded(Builder $query): void
    {
        $query->currentlyEmployed()
            ->whereHas('user', fn (Builder $user) => $user->whereNull('onboarded_at'));
    }

    /**
     * Whether the 201 File has been submitted, which locks it for the employee.
     *
     * Admins are never blocked by this; staff change a submitted file only
     * through an approved change request.
     */
    public function hasSubmittedFile(): bool
    {
        return $this->file_submitted_at !== null;
    }

    /**
     * Use the structured legal name without guessing missing name parts.
     */
    public function displayName(): string
    {
        $surname = trim((string) $this->pds?->surname);
        $firstName = trim((string) $this->pds?->first_name);

        if ($surname === '' || $firstName === '') {
            return Str::upper(Str::squish((string) $this->user?->name));
        }

        $givenNames = collect([$firstName, $this->pds?->middle_name, $this->pds?->name_extension])
            ->map(fn (?string $part): string => trim((string) $part))
            ->filter(fn (string $part): bool => $part !== '')
            ->implode(' ');

        return Str::upper(Str::squish($surname.', '.$givenNames));
    }

    /**
     * A non-null alphabetical key, selected before paginating employee lists.
     *
     * @return Builder<User>
     */
    public static function displayNameQuery(string $userIdColumn): Builder
    {
        return User::query()
            ->from((new User)->getTable().' as name_user')
            ->leftJoin((new self)->getTable().' as name_employee', 'name_employee.user_id', '=', 'name_user.id')
            ->leftJoin((new EmployeePds)->getTable().' as name_pds', 'name_pds.employee_id', '=', 'name_employee.id')
            ->whereColumn('name_user.id', $userIdColumn)
            ->selectRaw("UPPER(CASE
                WHEN COALESCE(TRIM(name_pds.surname), '') = '' OR COALESCE(TRIM(name_pds.first_name), '') = ''
                THEN TRIM(name_user.name)
                ELSE CONCAT(TRIM(name_pds.surname), ', ', TRIM(name_pds.first_name),
                    CASE WHEN COALESCE(TRIM(name_pds.middle_name), '') = '' THEN '' ELSE CONCAT(' ', TRIM(name_pds.middle_name)) END,
                    CASE WHEN COALESCE(TRIM(name_pds.name_extension), '') = '' THEN '' ELSE CONCAT(' ', TRIM(name_pds.name_extension)) END)
                END)");
    }

    /**
     * The employee's PDS record, prefilling the name from the linked user on first creation.
     */
    public function pdsRecord(): EmployeePds
    {
        return $this->pds()->firstOrCreate([], $this->defaultPdsAttributes());
    }

    /**
     * Seed a new PDS record from the employee record so the 201 File starts
     * pre-filled with the HR data already on file.
     *
     * @return array<string, mixed>
     */
    protected function defaultPdsAttributes(): array
    {
        $name = trim((string) $this->user?->name);
        $surname = null;
        $firstName = null;

        if ($name !== '') {
            $parts = preg_split('/\s+/', $name) ?: [];
            $surname = count($parts) > 1 ? array_pop($parts) : null;
            $firstName = implode(' ', $parts);
        }

        return [
            'surname' => $surname,
            'first_name' => $firstName,
            'mobile' => $this->phone,
            'date_of_birth' => $this->birthdate,
            'sex' => $this->gender,
            'civil_status' => $this->civil_status,
            'sss_number' => $this->sss_number,
            'philhealth_number' => $this->philhealth_number,
            'pagibig_number' => $this->pagibig_number,
            'tin' => $this->tin,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'emergency_contact_relationship' => $this->emergency_contact_relationship,
        ];
    }
}
