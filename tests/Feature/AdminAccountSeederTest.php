<?php

use App\Enums\Module;
use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeding creates the IT administrator with every module', function () {
    $this->seed(AdminAccountSeeder::class);

    $admin = User::query()->where('email', 'it@texasrenters.com')->sole();

    expect($admin->is_admin)->toBeTrue()
        ->and($admin->role)->toBe(UserRole::Admin)
        ->and($admin->module_access)->toBe(Module::values())
        ->and($admin->must_change_password)->toBeFalse()
        ->and($admin->onboarded_at)->not->toBeNull()
        ->and($admin->email_verified_at)->not->toBeNull();

    foreach (Module::cases() as $module) {
        expect($admin->canAccessModule($module))->toBeTrue();
    }
});

/**
 * Seeding is run again on every fresh setup. It must never reset a password
 * that has since been changed on a live install.
 */
test('reseeding leaves an existing account alone', function () {
    $this->seed(AdminAccountSeeder::class);

    $admin = User::query()->where('email', 'it@texasrenters.com')->sole();
    $admin->forceFill(['name' => 'Renamed', 'password' => bcrypt('changed-since')])->save();
    $hash = $admin->fresh()->password;

    $this->seed(AdminAccountSeeder::class);

    expect(User::query()->where('email', 'it@texasrenters.com')->count())->toBe(1);
    expect($admin->fresh())
        ->name->toBe('Renamed')
        ->password->toBe($hash);
});
