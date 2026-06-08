<?php

use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view departments index', function () {
    $admin = User::factory()->admin()->create();
    Department::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.departments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/departments/Index')
            ->has('departments', 2),
        );
});

test('admin can create, update and delete a department', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), [
            'name' => 'Operations',
            'description' => 'Core ops',
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.departments.index'));

    $department = Department::firstWhere('name', 'Operations');
    expect($department)->not->toBeNull();

    $this->actingAs($admin)
        ->put(route('admin.departments.update', $department), [
            'name' => 'Operations PH',
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.departments.index'));

    expect($department->fresh()->name)->toBe('Operations PH')
        ->and($department->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $department))
        ->assertRedirect(route('admin.departments.index'));

    expect(Department::find($department->id))->toBeNull();
});

test('department name must be unique', function () {
    $admin = User::factory()->admin()->create();
    Department::factory()->create(['name' => 'Finance']);

    $this->actingAs($admin)
        ->post(route('admin.departments.store'), ['name' => 'Finance'])
        ->assertSessionHasErrors('name');
});

test('admin can create a position tied to a department', function () {
    $admin = User::factory()->admin()->create();
    $department = Department::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.positions.store'), [
            'title' => 'Customer Support Specialist',
            'department_id' => $department->id,
        ])
        ->assertRedirect(route('admin.positions.index'));

    expect(Position::firstWhere('title', 'Customer Support Specialist')?->department_id)
        ->toBe($department->id);
});

test('staff cannot access department management', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.departments.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('admin.departments.store'), ['name' => 'Sneaky'])
        ->assertForbidden();
});
