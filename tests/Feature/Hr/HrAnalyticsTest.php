<?php

use App\Enums\EducationLevel;
use App\Enums\EmploymentStatus;
use App\Enums\LeaveStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\HrAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

it('counts headcount and average tenure', function (): void {
    Carbon::setTestNow('2026-07-01');

    Employee::factory()->create(['hire_date' => '2024-07-01']); // 24 months
    Employee::factory()->create(['hire_date' => '2025-07-01']); // 12 months

    $a = HrAnalytics::for();

    expect($a['headline']['headcount'])->toBe(2)
        ->and($a['headline']['averageTenureMonths'])->toBe(18)
        ->and($a['headline']['averageTenureLabel'])->toBe('1 yr 6 mo');
});

it('excludes staff without a hire date from tenure but not headcount', function (): void {
    Carbon::setTestNow('2026-07-01');

    Employee::factory()->create(['hire_date' => '2025-07-01']);
    Employee::factory()->create(['hire_date' => null]);

    $a = HrAnalytics::for();

    // Averaging over one, not two -- and it says so.
    expect($a['headline']['headcount'])->toBe(2)
        ->and($a['headline']['withHireDate'])->toBe(1)
        ->and($a['headline']['averageTenureMonths'])->toBe(12);
});

it('scopes figures to a department but still charts every department', function (): void {
    $sales = Department::factory()->create(['name' => 'Sales']);
    $ops = Department::factory()->create(['name' => 'Operations']);

    Employee::factory()->count(3)->create(['department_id' => $sales->id]);
    Employee::factory()->create(['department_id' => $ops->id]);

    $a = HrAnalytics::for($sales->id);

    $byDepartment = collect($a['byDepartment']);

    expect($a['headline']['headcount'])->toBe(3)
        ->and($a['scope']['departmentName'])->toBe('Sales')
        // Other departments remain charted, or there is nothing to compare
        // the filtered one against.
        ->and($byDepartment->firstWhere('label', 'Sales')['value'])->toBe(3)
        ->and($byDepartment->firstWhere('label', 'Sales')['highlighted'])->toBeTrue()
        ->and($byDepartment->firstWhere('label', 'Operations')['value'])->toBe(1)
        ->and($byDepartment->firstWhere('label', 'Operations')['highlighted'])->toBeFalse();
});

it('buckets ages into bands and names the gap', function (): void {
    Carbon::setTestNow('2026-07-01');

    Employee::factory()->create(['birthdate' => '2000-01-01']); // 26
    Employee::factory()->create(['birthdate' => '1990-01-01']); // 36
    Employee::factory()->create(['birthdate' => null]);

    $rows = collect(HrAnalytics::for()['demographics']['ageBands']);

    expect($rows->firstWhere('label', '25–34')['value'])->toBe(1)
        ->and($rows->firstWhere('label', '35–44')['value'])->toBe(1)
        ->and($rows->firstWhere('label', 'Not recorded')['value'])->toBe(1);
});

it('charts every recorded birthdate, however implausible', function (): void {
    Carbon::setTestNow('2026-07-01');

    // Bounded generation bands dropped these silently: a mistyped year simply
    // disappeared instead of showing up as the bad data it is.
    Employee::factory()->create(['birthdate' => '1930-01-01']); // 96
    Employee::factory()->create(['birthdate' => '2015-01-01']); // 11

    $rows = collect(HrAnalytics::for()['demographics']['ageBands']);

    expect($rows->sum('value'))->toBe(2)
        ->and($rows->firstWhere('label', '55 and over')['value'])->toBe(1)
        ->and($rows->firstWhere('label', 'Under 25')['value'])->toBe(1);
});

it('counts each employee once at their highest education level', function (): void {
    $employee = Employee::factory()->create();

    // Someone with several qualifications must not inflate every band.
    EmployeeEducation::factory()->for($employee)->create(['level' => EducationLevel::College]);
    EmployeeEducation::factory()->for($employee)->create(['level' => EducationLevel::Graduate]);

    $rows = collect(HrAnalytics::for()['demographics']['education']);

    expect($rows->firstWhere('label', EducationLevel::Graduate->label())['value'])->toBe(1)
        ->and($rows->firstWhere('label', EducationLevel::College->label())['value'])->toBe(0);
});

it('counts approved leave days only, for this year', function (): void {
    Carbon::setTestNow('2026-07-01');

    $user = User::factory()->staff()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-03-01', 'end_date' => '2026-03-03', 'days' => 3,
    ]);
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Pending->value,
        'start_date' => '2026-04-01', 'end_date' => '2026-04-05', 'days' => 5,
    ]);
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2025-03-01', 'end_date' => '2025-03-10', 'days' => 10,
    ]);

    // Pending is not utilization; last year is not this year.
    expect(HrAnalytics::for()['leave']['totalDays'])->toBe(3.0);
});

it('reports file completeness as a share of the scope', function (): void {
    Employee::factory()->create(['file_submitted_at' => now()]);
    Employee::factory()->count(3)->create(['file_submitted_at' => null]);

    $c = HrAnalytics::for()['fileCompleteness'];

    expect($c['total'])->toBe(4)
        ->and($c['submitted'])->toBe(1)
        ->and($c['submittedPercent'])->toBe(25);
});

it('survives an empty workforce without dividing by zero', function (): void {
    $a = HrAnalytics::for();

    expect($a['headline']['headcount'])->toBe(0)
        ->and($a['headline']['averageTenureMonths'])->toBe(0)
        ->and($a['fileCompleteness']['submittedPercent'])->toBe(0);
});

it('renders the analytics tab on the hr dashboard', function (): void {
    $admin = User::factory()->admin()->create();
    Employee::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('analytics.headline')
            ->has('analytics.demographics.ageBands')
            ->has('departmentOptions')
            ->where('analytics.headline.headcount', 2)
        );
});

it('filters the dashboard by department from the query string', function (): void {
    $admin = User::factory()->admin()->create();
    $sales = Department::factory()->create(['name' => 'Sales']);

    Employee::factory()->count(2)->create(['department_id' => $sales->id]);
    Employee::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.dashboard', ['department' => $sales->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('analytics.headline.headcount', 2)
            ->where('analytics.scope.departmentName', 'Sales')
        );
});

it('builds a cumulative headcount trend over twelve months', function (): void {
    Carbon::setTestNow('2026-07-15');

    Employee::factory()->create(['hire_date' => '2025-09-10']);
    Employee::factory()->create(['hire_date' => '2026-03-05']);

    $trend = collect(HrAnalytics::for()['trends']['headcount']);

    expect($trend)->toHaveCount(12)
        // Cumulative, so the last point is everyone hired to date, not joiners.
        ->and($trend->last()['value'])->toBe(2)
        // The window opens at the end of Aug 2025, before either hire.
        ->and($trend->first()['value'])->toBe(0)
        // Rises once and then again; nobody left, so it never falls here.
        ->and($trend->pluck('value')->unique()->values()->all())->toBe([0, 1, 2]);
});

/*
|--------------------------------------------------------------------------
| Snapshots count who is here; period figures count what happened
|--------------------------------------------------------------------------
|
| An employee row is never deleted -- resigning is a status -- so every
| figure on this dashboard has to say which of the two it is. Headcount,
| demographics, tenure, credits owed and pay describe the people who work
| here now. Hiring, departures and the twelve-month trends describe a
| stretch of time and must keep the people who have since left.
*/

it('leaves staff who have gone out of headcount and the demographic bands', function (): void {
    Carbon::setTestNow('2026-07-01');

    Employee::factory()->create([
        'hire_date' => '2024-07-01',
        'gender' => 'Female',
        'birthdate' => '1996-01-01',
    ]);
    Employee::factory()->create([
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-06-30',
        'hire_date' => '2020-07-01',
        'gender' => 'Male',
        'birthdate' => '1980-01-01',
    ]);

    $a = HrAnalytics::for();

    expect($a['headline']['headcount'])->toBe(1)
        // Tenure averaged over the leaver too read as a longer-served
        // workforce than the company actually has.
        ->and($a['headline']['averageTenureMonths'])->toBe(24)
        ->and(collect($a['demographics']['gender'])->firstWhere('label', 'Male'))->toBeNull()
        ->and(collect($a['tenure'])->sum('value'))->toBe(1)
        ->and($a['fileCompleteness']['total'])->toBe(1)
        ->and(collect($a['byDepartment'])->sum('value'))->toBe(1);
});

it('leaves the credits of someone who has gone out of the balance figures', function (): void {
    Employee::factory()->create(['leave_balance' => 6]);
    Employee::factory()->create([
        'employment_status' => EmploymentStatus::Terminated,
        'leave_balance' => 12,
    ]);

    $balance = HrAnalytics::for()['leaveBalance'];

    // Credits the company no longer owes anyone must not sit in the total.
    expect($balance['totalBalance'])->toBe(6.0)
        ->and(collect($balance['rows'])->sum('value'))->toBe(1);
});

it('keeps the leave a departed employee took this year', function (): void {
    Carbon::setTestNow('2026-07-15');

    $gone = User::factory()->staff()->create();
    Employee::factory()->for($gone)->create([
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-05-31',
    ]);

    LeaveRequest::factory()->create([
        'user_id' => $gone->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-03-02', 'end_date' => '2026-03-04', 'days' => 3,
    ]);

    $a = HrAnalytics::for();

    // Those days were taken and paid for. Dropping them would rewrite the
    // year every time somebody resigns.
    expect($a['leave']['totalDays'])->toBe(3.0)
        ->and($a['leaveStatus']['total'])->toBe(1);
});

it('lets the headcount trend fall in the month somebody left', function (): void {
    Carbon::setTestNow('2026-07-15');

    Employee::factory()->create(['hire_date' => '2025-09-10']);
    Employee::factory()->create([
        'hire_date' => '2025-09-10',
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-05-20',
    ]);

    $trend = collect(HrAnalytics::for()['trends']['headcount']);

    expect($trend->first()['value'])->toBe(0)
        // Both on the payroll in April, one of them gone by the end of May.
        ->and($trend[8]['value'])->toBe(2)
        ->and($trend[9]['value'])->toBe(1)
        ->and($trend->last()['value'])->toBe(1);
});

it('holds an undated departure in the trend rather than guessing when they went', function (): void {
    Carbon::setTestNow('2026-07-15');

    Employee::factory()->create([
        'hire_date' => '2025-09-10',
        'employment_status' => EmploymentStatus::Inactive,
        'separated_on' => null,
    ]);

    $trend = collect(HrAnalytics::for()['trends']['headcount']);

    expect($trend->last()['value'])->toBe(1);
});

it('reports approved leave days per month', function (): void {
    Carbon::setTestNow('2026-07-15');

    $user = User::factory()->staff()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-07-02', 'end_date' => '2026-07-04', 'days' => 3,
    ]);

    $months = collect(HrAnalytics::for()['trends']['leaveByMonth']);

    expect($months)->toHaveCount(12)
        ->and($months->last()['value'])->toBe(3.0)
        ->and($months->sum('value'))->toBe(3.0);
});

it('counts hires per quarter over the last eight', function (): void {
    Carbon::setTestNow('2026-07-15'); // Q3 2026

    Employee::factory()->count(2)->create(['hire_date' => '2026-07-02']); // this quarter
    Employee::factory()->create(['hire_date' => '2026-04-10']);           // last quarter
    Employee::factory()->create(['hire_date' => '2020-01-05']);           // outside the window
    Employee::factory()->create(['hire_date' => null]);

    $quarters = collect(HrAnalytics::for()['hiringByQuarter']['rows']);

    expect($quarters)->toHaveCount(8)
        ->and($quarters->last()['label'])->toBe('Q3 26')
        ->and($quarters->last()['hired'])->toBe(2)
        ->and($quarters[6]['hired'])->toBe(1)
        // The 2020 hire predates the window, so it is charted nowhere.
        ->and($quarters->sum('hired'))->toBe(3);
});

it('counts departures per quarter from the date they left', function (): void {
    Carbon::setTestNow('2026-07-15'); // Q3 2026

    Employee::factory()->create([
        'hire_date' => '2024-01-05',
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-07-01',
    ]);
    Employee::factory()->create([
        'hire_date' => '2024-01-05',
        'employment_status' => EmploymentStatus::Terminated,
        'separated_on' => '2026-04-20',
    ]);
    Employee::factory()->create(['hire_date' => '2024-01-05']); // still active

    $hiring = HrAnalytics::for()['hiringByQuarter'];
    $quarters = collect($hiring['rows']);

    expect($quarters->last()['left'])->toBe(1)
        ->and($quarters[6]['left'])->toBe(1)
        ->and($quarters->sum('left'))->toBe(2)
        ->and($hiring['undatedDepartures'])->toBe(0);
});

/**
 * The whole point of letting HR type the date: a departure recorded weeks
 * later belongs to the quarter the employee left, not the quarter the form
 * was submitted.
 */
it('charts a late-recorded departure in the quarter the employee actually left', function (): void {
    Carbon::setTestNow('2026-07-15'); // Q3 2026, recording a Q2 departure

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['hire_date' => '2024-01-05']);

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), [
            'name' => $employee->user->name,
            'email' => $employee->user->email,
            'hire_date' => '2024-01-05',
            'employment_status' => 'resigned',
            'separated_on' => '2026-05-31',
        ])
        ->assertRedirect();

    $quarters = collect(HrAnalytics::for()['hiringByQuarter']['rows']);

    expect($quarters->last()['label'])->toBe('Q3 26')
        ->and($quarters->last()['left'])->toBe(0)
        ->and($quarters[6]['label'])->toBe('Q2 26')
        ->and($quarters[6]['left'])->toBe(1);
});

it('reports former staff with no leaving date rather than charting them', function (): void {
    Carbon::setTestNow('2026-07-15');

    // Marked inactive before departures were dated, so there is no quarter
    // to place them in.
    Employee::factory()->count(2)->create([
        'hire_date' => '2024-01-05',
        'employment_status' => EmploymentStatus::Inactive,
        'separated_on' => null,
    ]);

    $hiring = HrAnalytics::for()['hiringByQuarter'];

    expect(collect($hiring['rows'])->sum('left'))->toBe(0)
        ->and($hiring['undatedDepartures'])->toBe(2);
});

it('counts a missed weekday as an absence but never approved leave', function (): void {
    Carbon::setTestNow('2026-07-08'); // a Wednesday

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'hire_date' => '2026-07-06', // Monday
    ]);

    // Monday worked, Tuesday on approved leave, Wednesday nothing at all.
    TimeEntry::factory()->create(['user_id' => $user->id, 'work_date' => '2026-07-06']);
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-07-07', 'end_date' => '2026-07-07', 'days' => 1,
    ]);

    $absences = HrAnalytics::for()['absences'];

    expect($absences['total'])->toBe(1)
        ->and(collect($absences['rows']))->toHaveCount(12)
        ->and(collect($absences['rows'])->last()['value'])->toBe(1);
});

it('ignores days before an employee was hired', function (): void {
    Carbon::setTestNow('2026-07-08');

    $user = User::factory()->staff()->create();
    Employee::factory()->create([
        'user_id' => $user->id,
        'hire_date' => '2026-07-08', // hired today, nothing before counts
    ]);

    expect(HrAnalytics::for()['absences']['total'])->toBe(1);
});

it('bands remaining leave credits and totals them', function (): void {
    Employee::factory()->create(['leave_balance' => 0, 'leave_accrued_ytd' => 2.5]);
    Employee::factory()->create(['leave_balance' => 3.5, 'leave_accrued_ytd' => 3.5]);
    Employee::factory()->create(['leave_balance' => 7, 'leave_accrued_ytd' => 7]);
    Employee::factory()->create(['leave_balance' => 12, 'leave_accrued_ytd' => 12]);

    $balance = HrAnalytics::for()['leaveBalance'];

    expect(collect($balance['rows'])->pluck('value', 'label')->all())->toBe([
        'None left' => 1,
        'Under 5 days' => 1,
        '5–10 days' => 1,
        'Over 10 days' => 1,
    ])
        ->and($balance['totalBalance'])->toBe(22.5)
        ->and($balance['averageBalance'])->toBe(5.63)
        ->and($balance['accruedThisYear'])->toBe(25.0);
});

it('bands a two-decimal balance that used to fall between the bands', function (): void {
    // 4.95 and 10.05 sat in the gaps left by one-decimal band bounds and were
    // counted in no band at all.
    Employee::factory()->create(['leave_balance' => 4.95]);
    Employee::factory()->create(['leave_balance' => 10.05]);

    $balance = HrAnalytics::for()['leaveBalance'];

    expect(collect($balance['rows'])->pluck('value', 'label')->all())->toBe([
        'None left' => 0,
        'Under 5 days' => 1,
        '5–10 days' => 0,
        'Over 10 days' => 1,
    ])->and($balance['totalBalance'])->toBe(15.0);
});

it('counts leave requests this year by outcome', function (): void {
    Carbon::setTestNow('2026-07-15');

    $user = User::factory()->staff()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    LeaveRequest::factory()->count(2)->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-07-02', 'end_date' => '2026-07-02', 'days' => 1,
    ]);
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Pending->value,
        'start_date' => '2026-07-03', 'end_date' => '2026-07-03', 'days' => 1,
    ]);
    // Last year, so outside the window.
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2025-07-03', 'end_date' => '2025-07-03', 'days' => 1,
    ]);

    $status = HrAnalytics::for()['leaveStatus'];

    expect($status['total'])->toBe(3)
        ->and(collect($status['rows'])->pluck('value', 'label')->all())
        ->toBe(['Approved' => 2, 'Pending' => 1]);
});

it('stamps a leaving date when a staff member stops being active', function (): void {
    Carbon::setTestNow('2026-07-15');

    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create(['hire_date' => '2024-01-05']);

    $payload = fn (string $status): array => [
        'name' => $employee->user->name,
        'email' => $employee->user->email,
        'employee_number' => $employee->employee_number,
        'department_id' => $employee->department_id,
        'position_id' => $employee->position_id,
        'hire_date' => '2024-01-05',
        'phone' => $employee->phone,
        'employment_status' => $status,
    ];

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), $payload('resigned'))
        ->assertRedirect();

    expect($employee->fresh()->separated_on->toDateString())->toBe('2026-07-15');

    // A later edit must not move the date they left.
    Carbon::setTestNow('2026-09-01');

    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), $payload('resigned'))
        ->assertRedirect();

    expect($employee->fresh()->separated_on->toDateString())->toBe('2026-07-15');

    // Reinstated, so there is no leaving date any more.
    $this->actingAs($admin)
        ->put(route('admin.staff.update', $employee), $payload('active'))
        ->assertRedirect();

    expect($employee->fresh()->separated_on)->toBeNull();
});
