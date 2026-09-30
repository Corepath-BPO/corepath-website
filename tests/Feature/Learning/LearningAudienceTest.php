<?php

use App\Enums\EmploymentStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function audienceAdmin(): User
{
    return User::factory()->withModules(['hr'])->create();
}

test('a material for a department reaches that department and nobody else', function () {
    Storage::fake('local');
    $accounting = Department::factory()->create();
    $insider = Employee::factory()->create(['department_id' => $accounting->id]);
    $outsider = Employee::factory()->create();

    $material = LearningMaterial::factory()->create(['title' => 'Month-end close']);
    $material->departments()->attach($accounting);
    $file = $material->attachUpload(UploadedFile::fake()->create('close.pdf', 10, 'application/pdf'));

    $this->actingAs($insider->user)
        ->get(route('learning.index'))
        ->assertInertia(fn (Assert $page) => $page->where('groups.0.materials.0.title', 'Month-end close'));
    $this->get(route('learning.show', $material))->assertOk();
    $this->get(route('learning.files.show', [$material, $file]))->assertOk();

    $this->actingAs($outsider->user)
        ->get(route('learning.index'))
        ->assertInertia(fn (Assert $page) => $page->has('groups', 0));
    $this->get(route('learning.show', $material))->assertNotFound();
    $this->get(route('learning.files.show', [$material, $file]))->assertNotFound();
});

test('a material for a person reaches that person whatever their department', function () {
    $picked = Employee::factory()->create();
    $other = Employee::factory()->create(['department_id' => $picked->department_id]);

    $material = LearningMaterial::factory()->create();
    $material->employees()->attach($picked);

    $this->actingAs($picked->user)->get(route('learning.show', $material))->assertOk();
    $this->actingAs($other->user)->get(route('learning.show', $material))->assertNotFound();
});

test('departments and people combine: anyone in either sees it', function () {
    $sales = Department::factory()->create();
    $inSales = Employee::factory()->create(['department_id' => $sales->id]);
    $picked = Employee::factory()->create();
    $neither = Employee::factory()->create();

    $material = LearningMaterial::factory()->create();
    $material->departments()->attach($sales);
    $material->employees()->attach($picked);

    expect(LearningMaterial::query()->visibleTo($inSales->user)->count())->toBe(1)
        ->and(LearningMaterial::query()->visibleTo($picked->user)->count())->toBe(1)
        ->and(LearningMaterial::query()->visibleTo($neither->user)->count())->toBe(0);
});

test('a material with no audience still reaches everyone, including accounts without an employee record', function () {
    LearningMaterial::factory()->create();
    LearningMaterial::factory()->create()->departments()->attach(Department::factory()->create());

    expect(LearningMaterial::query()->visibleTo(Employee::factory()->create()->user)->count())->toBe(1)
        ->and(LearningMaterial::query()->visibleTo(User::factory()->create())->count())->toBe(1);
});

test('an admin can target departments and people, and switch back to everyone', function () {
    $department = Department::factory()->create();
    $employee = Employee::factory()->create();

    $this->actingAs(audienceAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Targeted',
            'category' => 'Culture',
            'body' => '<p>Text.</p>',
            'audience' => 'specific',
            'department_ids' => [$department->id],
            'employee_ids' => [$employee->id],
        ])
        ->assertSessionHasNoErrors();

    $material = LearningMaterial::sole();
    expect($material->departments->modelKeys())->toBe([$department->id])
        ->and($material->employees->modelKeys())->toBe([$employee->id]);

    $this->put(route('admin.learning.update', $material), [
        'title' => 'Targeted',
        'category' => 'Culture',
        'body' => '<p>Text.</p>',
        'audience' => 'everyone',
        'department_ids' => [$department->id],
        'employee_ids' => [$employee->id],
    ])->assertSessionHasNoErrors();

    expect($material->departments()->count())->toBe(0)
        ->and($material->employees()->count())->toBe(0);
});

test('choosing specific people with nobody picked is refused', function () {
    $this->actingAs(audienceAdmin())
        ->post(route('admin.learning.store'), [
            'title' => 'Nobody',
            'category' => 'Culture',
            'body' => '<p>Text.</p>',
            'audience' => 'specific',
        ])
        ->assertSessionHasErrors(['audience' => 'Pick at least one department or person, or choose Everyone.']);
});

test('the editor offers departments and current staff by legal name, and shows the saved audience', function () {
    $department = Department::factory()->create(['name' => 'Accounting']);
    $current = Employee::factory()->create(['employment_status' => EmploymentStatus::Active]);
    $current->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan']);
    Employee::factory()->create(['employment_status' => EmploymentStatus::Resigned]);

    $material = LearningMaterial::factory()->create();
    $material->departments()->attach($department);

    $this->actingAs(audienceAdmin())
        ->get(route('admin.learning.edit', $material))
        ->assertInertia(fn (Assert $page) => $page
            ->where('material.audience', 'specific')
            ->where('material.department_ids', [$department->id])
            ->where('material.employee_ids', [])
            ->where('departmentOptions', fn ($options) => collect($options)->pluck('name')->contains('Accounting'))
            ->has('staffOptions', 1)
            ->where('staffOptions.0.name', 'DELA CRUZ, JUAN'));
});

test('the admin list summarises each audience', function () {
    $department = Department::factory()->create(['name' => 'Accounting']);
    LearningMaterial::factory()->create(['title' => 'For all']);
    $targeted = LearningMaterial::factory()->create(['title' => 'For some']);
    $targeted->departments()->attach($department);
    $targeted->employees()->attach(Employee::factory()->count(2)->create());

    $this->actingAs(audienceAdmin())
        ->get(route('admin.learning.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('materials', fn ($materials) => collect($materials)->firstWhere('title', 'For all')['audience_label'] === null
                && collect($materials)->firstWhere('title', 'For some')['audience_label'] === 'Accounting +2 people'));
});
