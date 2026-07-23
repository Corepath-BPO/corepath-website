<?php

use App\Enums\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('module resolves owning module from route name', function () {
    expect(Module::fromRouteName('admin.staff.index'))->toBe(Module::Hr);
    expect(Module::fromRouteName('admin.careers.index'))->toBe(Module::Recruitment);
    expect(Module::fromRouteName('admin.applications.show'))->toBe(Module::Recruitment);
    expect(Module::fromRouteName('admin.users.index'))->toBe(Module::Company);
    expect(Module::fromRouteName('admin.assets.index'))->toBe(Module::Inventory);
    expect(Module::fromRouteName('admin.requests.index'))->toBe(Module::Inventory);
    expect(Module::fromRouteName('dashboard'))->toBeNull();
    expect(Module::fromRouteName('admin.nonexistent.index'))->toBeNull();
});

test('module values lists every case', function () {
    expect(Module::values())->toBe(['hr', 'recruitment', 'company', 'inventory']);
});

test('canAccessModule respects admin flag and granted modules', function () {
    $restricted = User::factory()->withModules(['recruitment'])->create();

    expect($restricted->canAccessModule(Module::Recruitment))->toBeTrue();
    expect($restricted->canAccessModule('recruitment'))->toBeTrue();
    expect($restricted->canAccessModule(Module::Hr))->toBeFalse();

    $staff = User::factory()->staff()->create();
    expect($staff->canAccessModule(Module::Recruitment))->toBeFalse();
});

test('existing admins are backfilled with all modules', function () {
    $admin = User::factory()->admin()->create();

    expect($admin->fresh()->module_access)->toEqual(['hr', 'recruitment', 'company', 'inventory']);
});
