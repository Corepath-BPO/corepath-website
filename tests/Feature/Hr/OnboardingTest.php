<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('a newly invited staff member is redirected to onboarding', function () {
    $staff = User::factory()->notOnboarded()->create();
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertRedirect(route('onboarding.show'));
});

test('setting a new password clears the must change flag', function () {
    $staff = User::factory()->notOnboarded()->create();
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->put(route('onboarding.password'), [
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])
        ->assertRedirect(route('onboarding.show'));

    $staff->refresh();
    expect($staff->must_change_password)->toBeFalse()
        ->and(Hash::check('NewSecret123!', $staff->password))->toBeTrue();
});

test('completing the profile marks onboarding done and stores government ids', function () {
    $staff = User::factory()->notOnboarded()->create(['must_change_password' => false]);
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->post(route('onboarding.profile'), [
            'employee_number' => 'EMP-9001',
            'phone' => '0917-111-2222',
            'sss_number' => '34-1234567-8',
            'philhealth_number' => '12-345678901-2',
            'pagibig_number' => '1234-5678-9012',
            'tin' => '123-456-789-000',
        ])
        ->assertRedirect(route('dashboard'));

    $staff->refresh();
    expect($staff->onboarded_at)->not->toBeNull()
        ->and($staff->employee->sss_number)->toBe('34-1234567-8')
        ->and($staff->employee->employee_number)->toBe('EMP-9001');
});

test('an onboarded staff member reaches the dashboard normally', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk();
});
