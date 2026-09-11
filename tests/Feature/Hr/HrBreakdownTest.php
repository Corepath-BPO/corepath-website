<?php

use App\Enums\EducationLevel;
use App\Enums\EmploymentStatus;
use App\Enums\HrMetric;
use App\Enums\LeaveStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeEducation;
use App\Models\EmployeeSalary;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\HrAnalytics;
use App\Support\HrBreakdown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

/**
 * The names in a slice, in the order the table renders them.
 *
 * @param  array<string, mixed>  $breakdown
 * @return list<string>
 */
function names(array $breakdown): array
{
    return collect($breakdown['rows'])->pluck('cells.name')->all();
}

it('lists the staff behind an age band', function (): void {
    Carbon::setTestNow('2026-07-01');

    $young = User::factory()->staff()->create(['name' => 'Ana Reyes']);
    $older = User::factory()->staff()->create(['name' => 'Ben Cruz']);
    Employee::factory()->create(['user_id' => $young->id, 'birthdate' => '2000-01-01']); // 26
    Employee::factory()->create(['user_id' => $older->id, 'birthdate' => '1980-01-01']); // 46

    $breakdown = HrBreakdown::for(HrMetric::Age, '25-34', null);

    expect(names($breakdown))->toBe(['Ana Reyes'])
        ->and($breakdown['total'])->toBe(1)
        ->and($breakdown['rows'][0]['cells']['age'])->toBe('26');
});

it('lists the staff whose birthdate is missing under the not-recorded slice', function (): void {
    $named = User::factory()->staff()->create(['name' => 'No Birthdate']);
    Employee::factory()->create(['user_id' => $named->id, 'birthdate' => null]);
    Employee::factory()->create(['birthdate' => '1990-01-01']);

    expect(names(HrBreakdown::for(HrMetric::Age, HrAnalytics::NOT_RECORDED, null)))
        ->toBe(['No Birthdate']);
});

/**
 * The guard the whole page exists for: a slice that lists a different number
 * of people than the chart counted is worse than no page at all.
 */
it('lists exactly as many records as the chart counted, band for band', function (): void {
    Carbon::setTestNow('2026-07-01');

    Employee::factory()->count(3)->create(['birthdate' => '1995-01-01']); // 31
    Employee::factory()->count(2)->create(['birthdate' => '1975-01-01']); // 51
    Employee::factory()->create(['birthdate' => null]);

    foreach (HrAnalytics::for()['demographics']['ageBands'] as $band) {
        expect(HrBreakdown::for(HrMetric::Age, $band['key'], null)['total'])
            ->toBe((int) $band['value'], "age band {$band['key']}");
    }
});

it('matches the chart for tenure, credits, education and civil status', function (): void {
    Carbon::setTestNow('2026-07-01');

    Employee::factory()->create(['hire_date' => '2026-05-01', 'leave_balance' => 0, 'civil_status' => 'Single']);
    Employee::factory()->create(['hire_date' => '2024-01-01', 'leave_balance' => 3.5, 'civil_status' => 'Married']);
    Employee::factory()->create(['hire_date' => '2018-01-01', 'leave_balance' => 12, 'civil_status' => null]);

    EmployeeEducation::factory()->for(Employee::first())->create(['level' => EducationLevel::College]);

    $analytics = HrAnalytics::for();

    $pairs = [
        [HrMetric::Tenure, $analytics['tenure']],
        [HrMetric::LeaveBalance, $analytics['leaveBalance']['rows']],
        [HrMetric::Education, $analytics['demographics']['education']],
        [HrMetric::CivilStatus, $analytics['demographics']['civilStatus']],
    ];

    foreach ($pairs as [$metric, $rows]) {
        foreach ($rows as $row) {
            expect(HrBreakdown::for($metric, $row['key'], null)['total'])
                ->toBe((int) $row['value'], "{$metric->value} / {$row['key']}");
        }
    }
});

it('leaves out staff who have left a snapshot, and keeps them in a period', function (): void {
    Carbon::setTestNow('2026-07-01');

    $gone = User::factory()->staff()->create(['name' => 'Departed Dana']);
    Employee::factory()->create([
        'user_id' => $gone->id,
        'hire_date' => '2026-01-05',
        'separated_on' => '2026-04-10',
        'employment_status' => EmploymentStatus::Resigned,
        'birthdate' => '1995-01-01',
    ]);

    // A snapshot describes who works here now.
    expect(names(HrBreakdown::for(HrMetric::Age, null, null)))->toBe([]);

    // The quarter they left is a period, and dropping them would rewrite it.
    expect(names(HrBreakdown::for(HrMetric::Hiring, '2026-2', null)))
        ->toBe(['Departed Dana']);
});

it('scopes a slice to the department it was opened from', function (): void {
    $sales = Department::factory()->create(['name' => 'Sales']);
    $ops = Department::factory()->create(['name' => 'Operations']);

    $inSales = User::factory()->staff()->create(['name' => 'Sales Person']);
    Employee::factory()->create(['user_id' => $inSales->id, 'department_id' => $sales->id, 'gender' => 'Female']);
    Employee::factory()->create(['department_id' => $ops->id, 'gender' => 'Female']);

    expect(names(HrBreakdown::for(HrMetric::Gender, 'Female', $sales->id)))
        ->toBe(['Sales Person']);
});

it('lists the department slice whatever the dashboard is filtered to', function (): void {
    // The chart this comes from plots every department, so the department is
    // the slice rather than the scope -- filtering it twice would empty it.
    $sales = Department::factory()->create(['name' => 'Sales']);
    $ops = Department::factory()->create(['name' => 'Operations']);

    $inOps = User::factory()->staff()->create(['name' => 'Ops Person']);
    Employee::factory()->create(['user_id' => $inOps->id, 'department_id' => $ops->id]);

    expect(names(HrBreakdown::for(HrMetric::Department, (string) $ops->id, $sales->id)))
        ->toBe(['Ops Person']);
});

it('lists an absence register for one month only', function (): void {
    Carbon::setTestNow('2026-07-08'); // a Wednesday

    $user = User::factory()->staff()->create(['name' => 'Absent Alex']);
    Employee::factory()->create(['user_id' => $user->id, 'hire_date' => '2026-07-06']);

    // Monday worked, Tuesday on approved leave, Wednesday nothing at all.
    TimeEntry::factory()->create(['user_id' => $user->id, 'work_date' => '2026-07-06']);
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-07-07', 'end_date' => '2026-07-07', 'days' => 1,
    ]);

    $july = HrBreakdown::for(HrMetric::Absences, '2026-07', null);

    expect($july['total'])->toBe(1)
        ->and($july['rows'][0]['cells']['date'])->toBe('Wed, Jul 8, 2026')
        // A month the employee had not been hired in holds nothing.
        ->and(HrBreakdown::for(HrMetric::Absences, '2026-06', null)['total'])->toBe(0);
});

it('lists the roster as it stood at the end of a month', function (): void {
    Carbon::setTestNow('2026-07-15');

    $stayed = User::factory()->staff()->create(['name' => 'Still Here']);
    $left = User::factory()->staff()->create(['name' => 'Left In May']);

    Employee::factory()->create(['user_id' => $stayed->id, 'hire_date' => '2026-01-05']);
    Employee::factory()->create([
        'user_id' => $left->id,
        'hire_date' => '2026-01-05',
        'separated_on' => '2026-05-20',
        'employment_status' => EmploymentStatus::Resigned,
    ]);

    expect(names(HrBreakdown::for(HrMetric::Headcount, '2026-04', null)))
        ->toBe(['Left In May', 'Still Here'])
        ->and(names(HrBreakdown::for(HrMetric::Headcount, '2026-06', null)))
        ->toBe(['Still Here']);
});

it('lists the leave requests behind a type, a decision and a month', function (): void {
    Carbon::setTestNow('2026-07-15');

    $user = User::factory()->staff()->create(['name' => 'Leave Taker']);
    Employee::factory()->create(['user_id' => $user->id]);

    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'leave_type' => 'sick',
        'status' => LeaveStatus::Approved->value,
        'start_date' => '2026-07-02', 'end_date' => '2026-07-03', 'days' => 2,
    ]);
    LeaveRequest::factory()->create([
        'user_id' => $user->id,
        'leave_type' => 'vacation',
        'status' => LeaveStatus::Pending->value,
        'start_date' => '2026-06-02', 'end_date' => '2026-06-02', 'days' => 1,
    ]);

    // Utilisation is approved leave only, so the pending request is not in it.
    expect(HrBreakdown::for(HrMetric::LeaveType, 'sick', null)['total'])->toBe(1)
        ->and(HrBreakdown::for(HrMetric::LeaveType, 'vacation', null)['total'])->toBe(0)
        ->and(HrBreakdown::for(HrMetric::LeaveOutcome, 'pending', null)['total'])->toBe(1)
        ->and(HrBreakdown::for(HrMetric::LeaveMonth, '2026-07', null)['total'])->toBe(1)
        ->and(HrBreakdown::for(HrMetric::LeaveMonth, '2026-06', null)['total'])->toBe(0);
});

it('lists only the staff whose salary the pay chart could read', function (): void {
    Carbon::setTestNow('2026-07-15');

    $paid = User::factory()->staff()->create(['name' => 'Paid Pat']);
    $unpaid = User::factory()->staff()->create(['name' => 'No Salary Row']);

    $paidEmployee = Employee::factory()->create(['user_id' => $paid->id, 'gender' => 'Male']);
    Employee::factory()->create(['user_id' => $unpaid->id, 'gender' => 'Male']);

    EmployeeSalary::factory()->for($paidEmployee)->create([
        'amount' => 45000,
        'effective_date' => '2026-01-01',
    ]);

    $breakdown = HrBreakdown::for(HrMetric::PayGender, 'Male', null);

    // Padding the list with staff who have no salary row would make it
    // disagree with the group size the chart printed beside the median.
    expect(names($breakdown))->toBe(['Paid Pat'])
        ->and($breakdown['rows'][0]['cells']['pay'])->toBe('₱45,000');
});

it('renders the page, its chips and its rows', function (): void {
    Carbon::setTestNow('2026-07-01');

    $admin = User::factory()->admin()->create();
    Employee::factory()->create(['birthdate' => '1995-01-01']); // 31

    $this->actingAs($admin)
        ->get(route('admin.hr.breakdown', ['metric' => 'age', 'bucket' => '25-34']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/hr/Breakdown')
            ->where('metric.label', 'Age Distribution')
            ->where('bucket', '25-34')
            ->where('breakdown.total', 1)
            // The chips are the chart's own rows, counts and all.
            ->where('buckets.1.key', '25-34')
            ->where('buckets.1.value', 1)
        );
});

it('falls back to the whole metric when the bucket is not one the chart drew', function (): void {
    $admin = User::factory()->admin()->create();
    Employee::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.breakdown', ['metric' => 'gender', 'bucket' => 'invented']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('bucket', null)
            ->where('breakdown.total', 2)
        );
});

it('lands the absence register on the most recent month by itself', function (): void {
    Carbon::setTestNow('2026-07-08');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.breakdown', ['metric' => 'absences']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('bucket', '2026-07'));
});

it('404s on a metric that is not a chart', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/hr/breakdown/made-up')
        ->assertNotFound();
});

it('keeps staff out of the breakdown page', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.hr.breakdown', ['metric' => 'age']))
        ->assertForbidden();
});
