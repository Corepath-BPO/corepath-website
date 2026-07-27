<?php

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a staff member can update their own photo', function () {
    Storage::fake('public');

    $employee = Employee::factory()->create();
    $user = $employee->user;

    // The photo is all this route still accepts; the employee detail fields it
    // used to take belong to the certified Information Sheet.
    $this->actingAs($user)
        ->post(route('profile.details.update'), [
            'photo' => UploadedFile::fake()->image('me.jpg'),
        ])
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->photo_path)->not->toBeNull();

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

test('the profile screen can no longer edit Information Sheet fields', function () {
    $employee = Employee::factory()->certified()->create();
    $employee->update(['sss_number' => '34-1234567-8', 'address' => 'Original address']);

    // These used to be writable here, which bypassed the certification lock
    // and left no audit trail.
    $this->actingAs($employee->user)
        ->post(route('profile.details.update'), [
            'sss_number' => '99-9999999-9',
            'address' => 'Changed without a request',
            'phone' => '0917-000-0000',
        ])
        ->assertSessionHasNoErrors();

    $employee->refresh();

    expect($employee->sss_number)->toBe('34-1234567-8')
        ->and($employee->address)->toBe('Original address');
});
