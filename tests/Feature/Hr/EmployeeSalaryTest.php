<?php

use App\Enums\EmploymentStatus;
use App\Enums\SalaryChangeType;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSalary;
use App\Models\User;
use App\Support\HrAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

it('records a salary change against the employee', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.staff.salaries.store', $employee), [
            'effective_date' => '2026-01-01',
            'amount' => 45000,
            'change_type' => SalaryChangeType::Initial->value,
            'note' => 'On hire',
        ])
        ->assertRedirect();

    $salary = EmployeeSalary::firstOrFail();

    expect($salary->employee_id)->toBe($employee->id)
        ->and((float) $salary->amount)->toBe(45000.0)
        ->and($salary->change_type)->toBe(SalaryChangeType::Initial)
        // Attribution for the audit trail.
        ->and($salary->recorded_by)->toBe($admin->id);
});

it('treats the newest in-force row as current pay', function (): void {
    Carbon::setTestNow('2026-07-01');
    $employee = Employee::factory()->create();

    EmployeeSalary::factory()->for($employee)->create(['effective_date' => '2025-01-01', 'amount' => 30000]);
    EmployeeSalary::factory()->for($employee)->create(['effective_date' => '2026-01-01', 'amount' => 40000]);

    expect((float) $employee->currentSalary()->amount)->toBe(40000.0);
});

it('ignores a future-dated raise until it takes effect', function (): void {
    Carbon::setTestNow('2026-07-01');
    $employee = Employee::factory()->create();

    EmployeeSalary::factory()->for($employee)->create(['effective_date' => '2026-01-01', 'amount' => 40000]);
    // Agreed now, effective later -- must not be reported as current pay.
    EmployeeSalary::factory()->for($employee)->create(['effective_date' => '2026-10-01', 'amount' => 55000]);

    expect((float) $employee->currentSalary()->amount)->toBe(40000.0)
        ->and(HrAnalytics::for()['pay']['median'])->toBe(40000);
});

it('reports the median, not the mean', function (): void {
    Carbon::setTestNow('2026-07-01');

    // One shared department: DepartmentFactory draws its name from a short
    // list with unique(), so a per-employee department exhausts the pool.
    $department = Department::factory()->create();

    // One large salary would drag a mean to 95000; the median stays honest.
    foreach ([30000, 35000, 40000, 45000, 325000] as $amount) {
        $employee = Employee::factory()->create(['department_id' => $department->id]);
        EmployeeSalary::factory()->for($employee)->create([
            'effective_date' => '2026-01-01',
            'amount' => $amount,
        ]);
    }

    expect(HrAnalytics::for()['pay']['median'])->toBe(40000);
});

it('states how many staff the pay figures actually cover', function (): void {
    Carbon::setTestNow('2026-07-01');

    $paid = Employee::factory()->create();
    EmployeeSalary::factory()->for($paid)->create(['effective_date' => '2026-01-01', 'amount' => 40000]);
    Employee::factory()->count(3)->create();

    $pay = HrAnalytics::for()['pay'];

    // A median over one of four must not read as covering the workforce.
    expect($pay['covered'])->toBe(1)
        ->and($pay['total'])->toBe(4);
});

it('compares median pay by gender with group sizes', function (): void {
    Carbon::setTestNow('2026-07-01');

    foreach ([['Male', 50000], ['Male', 60000], ['Female', 55000]] as [$gender, $amount]) {
        $employee = Employee::factory()->create(['gender' => $gender]);
        EmployeeSalary::factory()->for($employee)->create([
            'effective_date' => '2026-01-01',
            'amount' => $amount,
        ]);
    }

    $byGender = collect(HrAnalytics::for()['pay']['byGender']);

    expect($byGender->firstWhere('label', 'Male')['value'])->toBe(55000)
        ->and($byGender->firstWhere('label', 'Male')['count'])->toBe(2)
        ->and($byGender->firstWhere('label', 'Female')['value'])->toBe(55000)
        ->and($byGender->firstWhere('label', 'Female')['count'])->toBe(1);
});

it('compares median pay by department', function (): void {
    Carbon::setTestNow('2026-07-01');
    $sales = Department::factory()->create(['name' => 'Sales']);

    $employee = Employee::factory()->create(['department_id' => $sales->id]);
    EmployeeSalary::factory()->for($employee)->create([
        'effective_date' => '2026-01-01',
        'amount' => 70000,
    ]);

    $byDept = collect(HrAnalytics::for()['pay']['byDepartmentName']);

    expect($byDept->firstWhere('label', 'Sales')['value'])->toBe(70000);
});

it('tracks median pay month by month', function (): void {
    Carbon::setTestNow('2026-07-15');
    $employee = Employee::factory()->create();

    EmployeeSalary::factory()->for($employee)->create(['effective_date' => '2026-01-01', 'amount' => 40000]);
    EmployeeSalary::factory()->for($employee)->create(['effective_date' => '2026-06-01', 'amount' => 50000]);

    $progression = collect(HrAnalytics::for()['pay']['progression']);

    expect($progression)->toHaveCount(12)
        ->and($progression->last()['value'])->toBe(50000)
        // Before the first record there is nothing in force.
        ->and($progression->first()['value'])->toBe(0);
});

/**
 * A salary row is never closed off -- the last one an employee had stays in
 * force forever -- so pay figures that count staff who have left keep paying
 * them. The median then answers what the company used to pay rather than what
 * it pays.
 */
it('leaves staff who have gone out of the current pay figures', function (): void {
    Carbon::setTestNow('2026-07-01');

    $staying = Employee::factory()->create();
    EmployeeSalary::factory()->for($staying)->create(['effective_date' => '2026-01-01', 'amount' => 30000]);

    $gone = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-04-30',
    ]);
    EmployeeSalary::factory()->for($gone)->create(['effective_date' => '2026-01-01', 'amount' => 90000]);

    $pay = HrAnalytics::for()['pay'];

    expect($pay['median'])->toBe(30000)
        ->and($pay['covered'])->toBe(1)
        ->and($pay['total'])->toBe(1);
});

it('drops a departed employee from the pay trend at the month they left', function (): void {
    Carbon::setTestNow('2026-07-15');

    $staying = Employee::factory()->create();
    EmployeeSalary::factory()->for($staying)->create(['effective_date' => '2025-01-01', 'amount' => 30000]);

    $gone = Employee::factory()->create([
        'employment_status' => EmploymentStatus::Resigned,
        'separated_on' => '2026-04-30',
    ]);
    EmployeeSalary::factory()->for($gone)->create(['effective_date' => '2025-01-01', 'amount' => 50000]);

    $progression = collect(HrAnalytics::for()['pay']['progression']);

    // March: both on the payroll, so the median of 30k and 50k.
    expect($progression[7]['value'])->toBe(40000)
        // Gone by the end of April, so only one salary is in force from then.
        ->and($progression[8]['value'])->toBe(30000)
        ->and($progression->last()['value'])->toBe(30000);
});

it('refuses a salary id belonging to another employee', function (): void {
    $admin = User::factory()->admin()->create();
    $mine = Employee::factory()->create();
    $theirs = Employee::factory()->create();
    $salary = EmployeeSalary::factory()->for($theirs)->create();

    // Route-model binding resolves both independently, so the controller has
    // to confirm they belong together.
    $this->actingAs($admin)
        ->delete(route('admin.staff.salaries.destroy', [$mine, $salary]))
        ->assertNotFound();

    expect(EmployeeSalary::count())->toBe(1);
});

it('keeps the record when the admin who entered it is deleted', function (): void {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();
    $salary = EmployeeSalary::factory()->for($employee)->create(['recorded_by' => $admin->id]);

    $admin->delete();

    // Attribution is lost; the salary itself must not be.
    expect($salary->fresh())->not->toBeNull()
        ->and($salary->fresh()->recorded_by)->toBeNull();
});

it('keeps staff out of the salary routes', function (): void {
    $staff = User::factory()->staff()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.staff.salaries.store', $employee), [
            'effective_date' => '2026-01-01',
            'amount' => 45000,
            'change_type' => SalaryChangeType::Initial->value,
        ])
        ->assertForbidden();

    expect(EmployeeSalary::count())->toBe(0);
});

it('shows an employee their own employment and salary', function (): void {
    Carbon::setTestNow('2026-07-01');

    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    EmployeeSalary::factory()->for($employee)->create([
        'effective_date' => '2026-01-01',
        'amount' => 42000,
    ]);

    $this->actingAs($user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('employment')
            ->has('salaries', 1)
            ->where('salaries.0.amount', 42000)
        );
});

it('never sends another employee salary to a staff member', function (): void {
    $user = User::factory()->staff()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    // Somebody else's pay must not appear in this response.
    $other = Employee::factory()->create();
    EmployeeSalary::factory()->for($other)->create(['amount' => 999000]);

    $this->actingAs($user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('salaries', 0));
});

it('hides who recorded the change from the employee', function (): void {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->staff()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    EmployeeSalary::factory()->for($employee)->create([
        'effective_date' => '2026-01-01',
        'recorded_by' => $admin->id,
    ]);

    // Which admin set someone's pay is not the employee's business.
    $this->actingAs($user)
        ->get(route('my.pds.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('salaries.0.recorded_by', null));
});
