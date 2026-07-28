<?php

use App\Enums\EducationLevel;
use App\Enums\LeaveStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\LeaveRequest;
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

    // Pending is not utilisation; last year is not this year.
    expect(HrAnalytics::for()['leave']['totalDays'])->toBe(3);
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
        // Rises once and then again, and never falls -- departures are not
        // recorded, which is why turnover is absent from the dashboard.
        ->and($trend->pluck('value')->unique()->values()->all())->toBe([0, 1, 2]);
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
        ->and($months->last()['value'])->toBe(3)
        ->and($months->sum('value'))->toBe(3);
});
