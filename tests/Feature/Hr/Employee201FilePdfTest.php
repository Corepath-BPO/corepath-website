<?php

use App\Models\Employee;
use App\Models\User;

it('streams the 201 file PDF for the owner', function (): void {
    $employee = Employee::factory()->create();

    $response = $this->actingAs($employee->user)->get(route('my.pds.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});

it('lets an admin download a staff 201 PDF', function (): void {
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->get(route('admin.staff.pds.pdf', $employee));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});

it('forbids a stranger from downloading another staff 201 PDF', function (): void {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->get(route('admin.staff.pds.pdf', $employee))
        ->assertForbidden();
});
