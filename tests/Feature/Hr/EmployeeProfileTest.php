<?php

use App\Enums\AwardType;
use App\Enums\EducationLevel;
use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\KpiReview;
use App\Models\PerformanceEvaluation;
use App\Models\User;
use App\Models\WorkShift;
use App\Models\WorkShiftAssignment;
use App\Support\EmployeeProfile;
use Inertia\Testing\AssertableInertia as Assert;

it('builds an empty profile for a brand-new employee without failing', function (): void {
    $employee = Employee::factory()->create();

    $profile = EmployeeProfile::for($employee);

    expect($profile['identity']['name'])->toBe($employee->displayName())
        ->and($profile['skills'])->toBe([])
        ->and($profile['educations'])->toBe([])
        ->and($profile['trainings'])->toBe([])
        ->and($profile['certificates'])->toBe([])
        ->and($profile['awards'])->toBe([])
        ->and($profile['honors'])->toBe([]);
});

it('uses only data the 201 file already holds', function (): void {
    $profile = EmployeeProfile::for(Employee::factory()->create());

    expect($profile)->not->toHaveKeys(['about_me', 'personal_quote', 'interests']);
});

it('lists skills by name, in the information sheet order', function (): void {
    $employee = Employee::factory()->create();
    $employee->skills()->create(['value' => 'QuickBooks']);
    $employee->skills()->create(['value' => 'Excel']);

    expect(EmployeeProfile::for($employee)['skills'])->toBe(['Excel', 'QuickBooks']);
});

it('puts the current role at the company first in work experience', function (): void {
    $employee = Employee::factory()->create(['hire_date' => '2024-03-01']);
    $employee->workExperiences()->create([
        'date_from' => '2020-01', 'date_to' => '2024-02',
        'position_title' => 'Bookkeeper', 'organization' => 'Acme',
    ]);

    $work = EmployeeProfile::for($employee->fresh())['work'];

    expect($work[0]['is_current_company'])->toBeTrue()
        ->and($work[1]['title'])->toBe('Bookkeeper');
});

it('includes unpublished awards, flagged, for HR', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['type' => AwardType::Excellence, 'is_published' => true]);
    Award::factory()->for($employee)->create(['type' => AwardType::EmployeeOfTheMonth, 'is_published' => false]);

    $awards = collect(EmployeeProfile::for($employee)['awards']);

    expect($awards)->toHaveCount(2)
        ->and($awards->where('is_published', false))->toHaveCount(1);
});

it('collects academic honors and leaves out the company core values', function (): void {
    CompanyProfile::current()->update(['core_values' => '<p>Integrity</p>']);
    $employee = Employee::factory()->create();
    $employee->educations()->create([
        'level' => EducationLevel::College, 'school_name' => 'UP Diliman',
        'degree_course' => 'BS Accountancy', 'year_graduated' => '2018', 'honors' => 'Cum Laude',
    ]);

    $profile = EmployeeProfile::for($employee);

    expect($profile)->not->toHaveKey('core_values')
        ->and($profile['honors'][0]['honors'])->toBe('Cum Laude');
});

it('gives HR the profile on the staff page', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/Show')
            ->has('profile.identity')
            ->has('profile.awards', 1)
        );
});

it('keeps the profile off the employee own 201 page', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('employee-201/Show')
            ->missing('profile')
        );
});

it('offers no self-service profile routes', function (): void {
    expect(Route::has('my.profile.pdf'))->toBeFalse()
        ->and(Route::has('my.profile.update'))->toBeFalse()
        ->and(Route::has('admin.staff.profile.update'))->toBeFalse();
});

it('fills the personal page from the 201 file, falling back to the PDS', function (): void {
    $employee = Employee::factory()->create([
        'gender' => null, 'civil_status' => null, 'sss_number' => '34-1234567-8',
        'emergency_contact_name' => null,
    ]);
    $employee->pds()->create([
        'surname' => 'Reyes', 'first_name' => 'Jane',
        'sex' => 'female', 'civil_status' => 'single', 'place_of_birth' => 'Quezon City',
        'citizenship' => 'Filipino', 'blood_type' => 'O+', 'height_m' => 1.6, 'weight_kg' => 55,
        'emergency_contact_name' => 'Ana Reyes', 'emergency_contact_relationship' => 'Mother',
        'tin' => '123-456-789',
    ]);

    $profile = EmployeeProfile::for($employee->fresh());
    $personal = collect($profile['personal'])->pluck('value', 'label');
    $ids = collect($profile['government_ids'])->pluck('value', 'label');
    $emergency = collect($profile['emergency_contact'])->pluck('value', 'label');

    expect($personal['Sex'])->toBe('Female')
        ->and($personal['Civil Status'])->toBe('Single')
        ->and($personal['Place of Birth'])->toBe('Quezon City')
        ->and($personal['Citizenship'])->toBe('Filipino')
        ->and($personal['Blood Type'])->toBe('O+')
        ->and($ids['SSS'])->toBe('34-1234567-8')
        ->and($ids['TIN'])->toBe('123-456-789')
        ->and($emergency['Name'])->toBe('Ana Reyes')
        ->and($emergency['Relationship'])->toBe('Mother');
});

it('shows the emergency contact corrected on the information sheet over the onboarding copy', function (): void {
    $employee = Employee::factory()->create([
        'emergency_contact_name' => 'Earl Banawa', 'emergency_contact_phone' => '09516533533',
    ]);
    $employee->pds()->create(['emergency_contact_name' => 'Alex Banawa']);

    $emergency = collect(EmployeeProfile::for($employee->fresh())['emergency_contact'])->pluck('value', 'label');

    expect($emergency['Name'])->toBe('Alex Banawa')
        ->and($emergency['Phone'])->toBe('09516533533');
});

it('summarises tenure, today\'s schedule, latest released reviews and leave balance', function (): void {
    $employee = Employee::factory()->create(['hire_date' => now()->subYears(2)->subMonths(3)->toDateString(), 'leave_balance' => 7.5]);
    $shift = WorkShift::factory()->create(['name' => 'Night', 'starts_at' => '21:00:00', 'ends_at' => '06:00:00']);
    WorkShiftAssignment::factory()->create([
        'employee_id' => $employee->id, 'work_shift_id' => $shift->id, 'effective_from' => now()->subMonth()->toDateString(),
    ]);
    KpiReview::factory()->for($employee)->forPeriod(now()->startOfMonth()->subMonths(2)->toDateString())->released(3.0)->create();
    KpiReview::factory()->for($employee)->forPeriod(now()->startOfMonth()->subMonth()->toDateString())->released(4.6)->create();
    // A draft is HR's work in progress, never the "latest result".
    KpiReview::factory()->for($employee)->forPeriod(now()->startOfMonth()->toDateString())->create(['overall_score' => 1.0]);
    PerformanceEvaluation::factory()->for($employee)->released(76.85)->create();

    $glance = EmployeeProfile::for($employee->fresh())['at_a_glance'];

    expect($glance['tenure'])->toBe('2 years 3 months')
        ->and($glance['schedule'])->toBe(['name' => 'Night', 'window' => '9:00 PM – 6:00 AM'])
        ->and($glance['latest_kpi'])->toMatchArray(['score' => 4.6, 'band' => 'Outstanding'])
        ->and($glance['latest_evaluation'])->toMatchArray(['score' => 76.85, 'band' => 'Requires Improvement', 'display' => '76.85%'])
        ->and($glance['leave_balance'])->toBe(7.5);
});

it('reads an appraisal released before the percentage form out of five', function (): void {
    $employee = Employee::factory()->create();
    PerformanceEvaluation::factory()->for($employee)->released()->create([
        'overall_percent' => null,
        'overall_score' => 4.30,
    ]);

    expect(EmployeeProfile::for($employee->fresh())['at_a_glance']['latest_evaluation'])
        ->toMatchArray(['score' => 86.0, 'band' => 'Satisfactory', 'display' => '86.00%']);
});

it('leaves the glance fields empty for a new hire with no history', function (): void {
    $employee = Employee::factory()->create(['hire_date' => null]);

    $glance = EmployeeProfile::for($employee)['at_a_glance'];

    expect($glance['tenure'])->toBeNull()
        ->and($glance['schedule'])->toBeNull()
        ->and($glance['latest_kpi'])->toBeNull()
        ->and($glance['latest_evaluation'])->toBeNull();
});
