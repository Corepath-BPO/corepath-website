<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('creating an admin persists selected modules', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Rita Recruiter',
        'email' => 'rita@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => true,
        'module_access' => ['recruitment'],
    ])->assertRedirect(route('admin.users.index'));

    $created = User::where('email', 'rita@example.com')->firstOrFail();
    expect($created->module_access)->toEqual(['recruitment']);
});

test('creating a non-admin stores null module access', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Sam Staff',
        'email' => 'sam@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => false,
    ])->assertRedirect(route('admin.users.index'));

    expect(User::where('email', 'sam@example.com')->firstOrFail()->module_access)->toBeNull();
});

test('an admin must have at least one module', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'No Modules',
        'email' => 'none@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => true,
        'module_access' => [],
    ])->assertSessionHasErrors('module_access');
});

test('invalid module values are rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Bad Module',
        'email' => 'bad@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'is_admin' => true,
        'module_access' => ['payroll'],
    ])->assertSessionHasErrors('module_access.0');
});

test('updating another admin persists module changes', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $target), [
        'name' => $target->name,
        'email' => $target->email,
        'is_admin' => true,
        'module_access' => ['hr'],
    ])->assertRedirect(route('admin.users.index'));

    expect($target->fresh()->module_access)->toEqual(['hr']);
});

test('an admin cannot remove their own company module', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'is_admin' => true,
        'module_access' => ['hr', 'recruitment'],
    ])->assertForbidden();

    expect($admin->fresh()->module_access)->toContain('company');
});
