<?php

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a staff member can update their own details and photo', function () {
    Storage::fake('public');

    $employee = Employee::factory()->create();
    $user = $employee->user;

    $this->actingAs($user)
        ->post(route('profile.details.update'), [
            'photo' => UploadedFile::fake()->image('me.jpg'),
            'phone' => '0917-555-1234',
            'address' => '123 Main St',
            'sss_number' => '34-1234567-8',
        ])
        ->assertRedirect(route('profile.edit'));

    $user->refresh();
    $employee->refresh();

    expect($user->photo_path)->not->toBeNull()
        ->and($employee->phone)->toBe('0917-555-1234')
        ->and($employee->address)->toBe('123 Main St')
        ->and($employee->sss_number)->toBe('34-1234567-8');

    Storage::disk('public')->assertExists(
        str_replace('/storage/', '', $user->photo_path),
    );
});

test('the profile settings page exposes the employee details for staff', function () {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->get(route('profile.edit'))
        ->assertOk();
});
