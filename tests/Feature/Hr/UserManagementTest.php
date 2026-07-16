<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('an admin can create an administrator user', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New Admin',
            'email' => 'newadmin@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'is_admin' => true,
            'module_access' => ['hr', 'recruitment', 'company'],
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::firstWhere('email', 'newadmin@example.com');
    expect($user)->not->toBeNull()
        ->and($user->is_admin)->toBeTrue()
        ->and($user->role)->toBe(UserRole::Admin)
        ->and(Hash::check('Secret123!', $user->password))->toBeTrue();
});

test('an admin can create a non-admin user', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Plain User',
            'email' => 'plain@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'is_admin' => false,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(User::firstWhere('email', 'plain@example.com')->is_admin)->toBeFalse();
});

test('an admin can edit a user without changing the password', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->staff()->create(['name' => 'Old Name']);
    $original = $target->password;

    $this->actingAs($admin)
        ->put(route('admin.users.update', $target), [
            'name' => 'New Name',
            'email' => 'newemail@example.com',
            'is_admin' => true,
            'module_access' => ['hr', 'recruitment', 'company'],
        ])
        ->assertRedirect(route('admin.users.index'));

    $target->refresh();
    expect($target->name)->toBe('New Name')
        ->and($target->email)->toBe('newemail@example.com')
        ->and($target->is_admin)->toBeTrue()
        ->and($target->role)->toBe(UserRole::Admin)
        ->and($target->password)->toBe($original);
});

test('an admin can reset a user password when editing', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'password' => 'BrandNew123!',
            'password_confirmation' => 'BrandNew123!',
        ])
        ->assertRedirect(route('admin.users.index'));

    expect(Hash::check('BrandNew123!', $target->fresh()->password))->toBeTrue();
});

test('an admin cannot remove their own admin access', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_admin' => false,
        ])
        ->assertForbidden();

    expect($admin->fresh()->is_admin)->toBeTrue();
});

test('an admin can delete another user', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $target))
        ->assertRedirect(route('admin.users.index'));

    expect(User::find($target->id))->toBeNull();
});

test('an admin cannot delete their own account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();

    expect(User::find($admin->id))->not->toBeNull();
});

test('staff cannot create or delete users', function () {
    $staff = User::factory()->staff()->create();
    $target = User::factory()->create();

    $this->actingAs($staff)
        ->post(route('admin.users.store'), [
            'name' => 'x',
            'email' => 'x@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->delete(route('admin.users.destroy', $target))
        ->assertForbidden();
});
