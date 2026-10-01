<?php

use App\Enums\AwardType;
use App\Enums\EducationLevel;
use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Support\EmployeeProfile;

it('builds an empty profile for a brand-new employee without failing', function (): void {
    $employee = Employee::factory()->create();

    $profile = EmployeeProfile::for($employee, false);

    expect($profile['identity']['name'])->toBe($employee->displayName())
        ->and($profile['interests'])->toBe([])
        ->and($profile['skills'])->toBe([])
        ->and($profile['educations'])->toBe([])
        ->and($profile['trainings'])->toBe([])
        ->and($profile['certificates'])->toBe([])
        ->and($profile['awards'])->toBe([])
        ->and($profile['honors'])->toBe([]);
});

it('lists skills with their levels and the self-description fields', function (): void {
    $employee = Employee::factory()->create([
        'about_me' => 'I like tidy books.',
        'personal_quote' => 'Measure twice.',
        'interests' => ['Running'],
    ]);
    $employee->skills()->create(['value' => 'Excel', 'level' => 5]);
    $employee->skills()->create(['value' => 'QuickBooks', 'level' => null]);

    $profile = EmployeeProfile::for($employee, false);

    expect($profile['about_me'])->toBe('I like tidy books.')
        ->and($profile['personal_quote'])->toBe('Measure twice.')
        ->and($profile['interests'])->toBe(['Running'])
        ->and(collect($profile['skills'])->pluck('level', 'name')->all())
        ->toBe(['Excel' => 5, 'QuickBooks' => null]);
});

it('puts the current role at the company first in work experience', function (): void {
    $employee = Employee::factory()->create(['hire_date' => '2024-03-01']);
    $employee->workExperiences()->create([
        'date_from' => '2020-01', 'date_to' => '2024-02',
        'position_title' => 'Bookkeeper', 'organization' => 'Acme',
    ]);

    $work = EmployeeProfile::for($employee->fresh(), false)['work'];

    expect($work[0]['is_current_company'])->toBeTrue()
        ->and($work[1]['title'])->toBe('Bookkeeper');
});

it('shows only published awards unless asked for all', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['type' => AwardType::Excellence, 'is_published' => true]);
    Award::factory()->for($employee)->create(['type' => AwardType::EmployeeOfTheMonth, 'is_published' => false]);

    expect(EmployeeProfile::for($employee, false)['awards'])->toHaveCount(1)
        ->and(EmployeeProfile::for($employee, true)['awards'])->toHaveCount(2);
});

it('collects academic honors and the company core values', function (): void {
    CompanyProfile::current()->update(['core_values' => '<p>Integrity</p>']);
    $employee = Employee::factory()->create();
    $employee->educations()->create([
        'level' => EducationLevel::College, 'school_name' => 'UP Diliman',
        'degree_course' => 'BS Accountancy', 'year_graduated' => '2018', 'honors' => 'Cum Laude',
    ]);

    $profile = EmployeeProfile::for($employee, false);

    expect($profile['core_values'])->toBe('<p>Integrity</p>')
        ->and($profile['honors'][0]['honors'])->toBe('Cum Laude');
});
