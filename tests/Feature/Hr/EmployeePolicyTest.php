<?php

use App\Models\Employee;
use App\Models\User;

it('authorizes own employee or any admin, denies other staff', function (): void {
    $owner = User::factory()->staff()->create();
    $employee = Employee::factory()->for($owner)->create();
    $admin = User::factory()->create(['is_admin' => true]);
    $stranger = User::factory()->staff()->create();

    expect($owner->can('view', $employee))->toBeTrue()
        ->and($owner->can('update', $employee))->toBeTrue()
        ->and($admin->can('view', $employee))->toBeTrue()
        ->and($admin->can('update', $employee))->toBeTrue()
        ->and($stranger->can('view', $employee))->toBeFalse()
        ->and($stranger->can('update', $employee))->toBeFalse();
});
