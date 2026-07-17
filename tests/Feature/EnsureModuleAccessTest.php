<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('full admin can reach every module', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.staff.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.careers.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
});

test('restricted admin is blocked from modules they lack', function () {
    $recruiter = User::factory()->withModules(['recruitment'])->create();

    $this->actingAs($recruiter)->get(route('admin.careers.index'))->assertOk();
    $this->actingAs($recruiter)->get(route('admin.staff.index'))->assertForbidden();
    $this->actingAs($recruiter)->get(route('admin.users.index'))->assertForbidden();
});

test('hr-only admin is blocked from recruitment and company', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hr)->get(route('admin.staff.index'))->assertOk();
    $this->actingAs($hr)->get(route('admin.careers.index'))->assertForbidden();
    $this->actingAs($hr)->get(route('admin.contact-requests.index'))->assertForbidden();
});

test('inventory-only admin reaches inventory but not other modules', function () {
    $it = User::factory()->withModules(['inventory'])->create();

    $this->actingAs($it)->get(route('admin.assets.index'))->assertOk();
    $this->actingAs($it)->get(route('admin.issuances.index'))->assertOk();
    $this->actingAs($it)->get(route('admin.accounts.index'))->assertOk();
    $this->actingAs($it)->get(route('admin.staff.index'))->assertForbidden();
});

test('hr-only admin is blocked from inventory', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this->actingAs($hr)->get(route('admin.assets.index'))->assertForbidden();
});
