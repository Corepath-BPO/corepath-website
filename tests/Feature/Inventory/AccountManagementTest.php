<?php

use App\Enums\AccountSystem;
use App\Models\Account;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('admin can view the accounts index', function () {
    $admin = User::factory()->admin()->create();
    Account::factory()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('admin.accounts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/accounts/Index')
            ->has('accounts', 2),
        );
});

test('admin can revoke an active account', function () {
    $admin = User::factory()->admin()->create();
    $account = Account::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.accounts.revoke', $account))
        ->assertRedirect();

    expect($account->fresh()->date_revoked)->not->toBeNull();
});

test('revoking an already revoked account leaves the original date', function () {
    $admin = User::factory()->admin()->create();
    $account = Account::factory()->revoked()->create();
    $original = $account->date_revoked;

    $this->actingAs($admin)
        ->post(route('admin.accounts.revoke', $account));

    expect($account->fresh()->date_revoked->toDateString())
        ->toBe($original->toDateString());
});

test('admin can create a standalone account for an employee', function () {
    $admin = User::factory()->admin()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.accounts.store'), [
            'employee_id' => $employee->id,
            'system' => AccountSystem::Vpn->value,
            'username_or_email' => 'jane.vpn',
            'date_granted' => '2026-07-17',
        ])
        ->assertRedirect();

    expect(Account::where('employee_id', $employee->id)->where('username_or_email', 'jane.vpn')->exists())
        ->toBeTrue();
});

test('staff cannot access accounts', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('admin.accounts.index'))
        ->assertForbidden();
});
