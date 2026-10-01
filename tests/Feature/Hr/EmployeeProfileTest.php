<?php

use App\Enums\AwardType;
use App\Enums\EducationLevel;
use App\Models\Award;
use App\Models\CompanyProfile;
use App\Models\Employee;
use App\Models\User;
use App\Support\EmployeeProfile;
use Inertia\Testing\AssertableInertia as Assert;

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

function profilePayload(array $overrides = []): array
{
    return array_merge([
        'about_me' => 'Numbers person.',
        'personal_quote' => 'Keep it simple.',
        'interests' => ['Travel'],
        'skills' => [],
    ], $overrides);
}

it('lets an owner with a locked 201 file update their profile', function (): void {
    $employee = Employee::factory()->certified()->create();
    $skill = $employee->skills()->create(['value' => 'Excel']);

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['skills' => [['id' => $skill->id, 'level' => 4]]]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($employee->fresh()->about_me)->toBe('Numbers person.')
        ->and($skill->fresh()->level)->toBe(4)
        ->and($skill->fresh()->value)->toBe('Excel');
});

it('lets an admin update any employee profile', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->put(route('admin.staff.profile.update', $employee), profilePayload())
        ->assertRedirect();

    expect($employee->fresh()->personal_quote)->toBe('Keep it simple.');
});

it('forbids a stranger from updating another profile', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->put(route('admin.staff.profile.update', $employee), profilePayload())
        ->assertForbidden();
});

it('refuses to rate a skill that belongs to someone else', function (): void {
    $employee = Employee::factory()->create();
    $other = Employee::factory()->create();
    $foreignSkill = $other->skills()->create(['value' => 'Welding']);

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['skills' => [['id' => $foreignSkill->id, 'level' => 5]]]))
        ->assertSessionHasErrors(['skills.0.id']);

    expect($foreignSkill->fresh()->level)->toBeNull();
});

it('validates profile field limits', function (array $overrides, string $field): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload($overrides))
        ->assertSessionHasErrors([$field]);
})->with([
    'about me too long' => [['about_me' => str_repeat('a', 2001)], 'about_me'],
    'quote too long' => [['personal_quote' => str_repeat('a', 256)], 'personal_quote'],
    'too many interests' => [['interests' => array_map(fn (int $i): string => "Interest {$i}", range(1, 11))], 'interests'],
    'interest too long' => [['interests' => [str_repeat('a', 41)]], 'interests.0'],
]);

it('rejects a skill level outside 1 to 5', function (): void {
    $employee = Employee::factory()->create();
    $skill = $employee->skills()->create(['value' => 'Excel']);

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['skills' => [['id' => $skill->id, 'level' => 6]]]))
        ->assertSessionHasErrors(['skills.0.level']);
});

it('tidies interests: trims, drops blanks and repeats', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['interests' => ['', ' Travel ', 'travel']]))
        ->assertSessionHasNoErrors();

    expect($employee->fresh()->interests)->toBe(['Travel']);
});

it('gives the employee their profile on the 201 page, published awards only', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false]);

    $this->actingAs($employee->user)
        ->get(route('my.pds.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('employee-201/Show')
            ->has('profile.identity')
            ->has('profile.awards', 0)
            ->where('canEditProfile', true)
            ->where('profileEndpoints.update', route('my.profile.update', absolute: false))
            ->where('profileEndpoints.pdf', route('my.profile.pdf', absolute: false))
        );
});

it('gives HR the profile on the staff page with every award', function (): void {
    $employee = Employee::factory()->create();
    Award::factory()->for($employee)->create(['is_published' => false]);
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.staff.show', $employee))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/Show')
            ->has('profile.awards', 1)
            ->where('canEditProfile', true)
            ->where('profileEndpoints.update', route('admin.staff.profile.update', $employee, absolute: false))
            ->where('profileEndpoints.pdf', route('admin.staff.pdf', $employee, absolute: false))
        );
});

it('rejects a non-text interest as a validation error, not a crash', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->put(route('my.profile.update'), profilePayload(['interests' => [['nested']]]))
        ->assertSessionHasErrors(['interests.0']);
});
