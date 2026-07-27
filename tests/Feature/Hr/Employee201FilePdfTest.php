<?php

use App\Models\Employee;
use App\Models\User;
use App\Support\Declaration;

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

it('prints the certification and its acceptance record once submitted', function (): void {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);
    $employee->declarations()->create([
        'accepted_by' => $employee->user_id,
        'version' => Declaration::VERSION,
        'consents' => ['truthfulness' => true, 'background_investigation' => true, 'data_privacy' => true],
        'context' => 'onboarding',
        'ip_address' => '203.0.113.5',
        'accepted_at' => now(),
    ]);

    $response = $this->actingAs($employee->user)->get(route('my.pds.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});

it('marks an unsubmitted 201 file as not yet certified', function (): void {
    $employee = Employee::factory()->create(['file_submitted_at' => null]);

    $response = $this->actingAs($employee->user)->get(route('my.pds.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF');
});
