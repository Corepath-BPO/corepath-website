<?php

use App\Models\Employee;
use App\Models\User;
use App\Support\ImageStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('an admin can set a staff photo', function () {
    Storage::fake('public');
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.photo.update', $employee), [
            'photo' => UploadedFile::fake()->image('portrait.jpg', 800, 800),
        ])
        ->assertSessionHasNoErrors();

    $path = $employee->user->fresh()->photo_path;

    expect($path)->toStartWith('/storage/staff-photos/')
        // Goes through ImageStorage, so it is optimised like any other upload.
        // The format follows the GD build: WebP where available, PNG otherwise.
        ->and($path)->toEndWith('.'.ImageStorage::outputFormat());

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $path));
});

test('replacing a photo removes the previous file', function () {
    Storage::fake('public');
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.staff.photo.update', $employee), [
        'photo' => UploadedFile::fake()->image('first.jpg'),
    ])->assertSessionHasNoErrors();

    $first = $employee->user->fresh()->photo_path;

    $this->actingAs($admin)->post(route('admin.staff.photo.update', $employee), [
        'photo' => UploadedFile::fake()->image('second.jpg'),
    ])->assertSessionHasNoErrors();

    $second = $employee->user->fresh()->photo_path;

    expect($second)->not->toBe($first);
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $first));
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $second));
});

test('an admin can remove a staff photo', function () {
    Storage::fake('public');
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->post(route('admin.staff.photo.update', $employee), [
        'photo' => UploadedFile::fake()->image('portrait.jpg'),
    ])->assertSessionHasNoErrors();

    $path = $employee->user->fresh()->photo_path;

    $this->actingAs($admin)
        ->delete(route('admin.staff.photo.destroy', $employee))
        ->assertSessionHasNoErrors();

    expect($employee->user->fresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $path));
});

test('the upload must be an image within the size limit', function () {
    Storage::fake('public');
    $employee = Employee::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.staff.photo.update', $employee), [
            'photo' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('photo');

    expect($employee->user->fresh()->photo_path)->toBeNull();
});

test('staff cannot set another staff member photo', function () {
    $employee = Employee::factory()->create();
    $stranger = User::factory()->staff()->create();

    $this->actingAs($stranger)
        ->post(route('admin.staff.photo.update', $employee), [
            'photo' => UploadedFile::fake()->image('portrait.jpg'),
        ])
        ->assertForbidden();

    expect($employee->user->fresh()->photo_path)->toBeNull();
});
