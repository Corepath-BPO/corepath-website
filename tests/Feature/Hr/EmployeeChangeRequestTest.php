<?php

use App\Enums\ChangeRequestStatus;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a staff member with a locked file can ask HR for a correction', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);

    $this->actingAs($employee->user)
        ->post(route('my.change-requests.store'), [
            'section' => 'Contact & Address',
            'body' => 'I have moved. My address is now 48 Mabini Avenue, Cebu City.',
            'attachment' => UploadedFile::fake()->create('proof-of-billing.pdf', 120, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $changeRequest = $employee->changeRequests()->sole();

    expect($changeRequest->status)->toBe(ChangeRequestStatus::Pending)
        ->and($changeRequest->requested_by)->toBe($employee->user_id)
        ->and($changeRequest->section)->toBe('Contact & Address')
        ->and($changeRequest->attachment_name)->toBe('proof-of-billing.pdf');

    // Supporting documents are personal records; they must not be public.
    Storage::disk('local')->assertExists($changeRequest->attachment_path);
});

test('a request needs a meaningful description', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);

    $this->actingAs($employee->user)
        ->post(route('my.change-requests.store'), ['body' => 'fix'])
        ->assertSessionHasErrors('body');

    expect($employee->changeRequests()->count())->toBe(0);
});

test('a staff member cannot raise a request against someone else', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);
    $stranger = User::factory()->staff()->create();
    $stranger->employee()->create([]);

    $this->actingAs($stranger)
        ->post(route('my.change-requests.store'), [
            'body' => 'Please change the address on this file to mine.',
        ])
        ->assertSessionHasNoErrors();

    // It lands on the requester's own file, never the other employee's.
    expect($employee->changeRequests()->count())->toBe(0)
        ->and($stranger->employee->changeRequests()->count())->toBe(1);
});

test('an admin sees pending requests and can resolve one', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);
    $admin = User::factory()->create(['is_admin' => true]);

    $changeRequest = $employee->changeRequests()->create([
        'requested_by' => $employee->user_id,
        'body' => 'My surname changed after marriage.',
        'status' => ChangeRequestStatus::Pending,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.change-requests.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/change-requests/Index')
            ->where('pendingCount', 1)
            ->has('requests.data', 1)
            ->etc()
        );

    $this->actingAs($admin)
        ->put(route('admin.change-requests.update', $changeRequest), [
            'status' => ChangeRequestStatus::Completed->value,
            'review_note' => 'Updated from the marriage certificate.',
        ])
        ->assertSessionHasNoErrors();

    $changeRequest->refresh();

    expect($changeRequest->status)->toBe(ChangeRequestStatus::Completed)
        ->and($changeRequest->reviewed_by)->toBe($admin->id)
        ->and($changeRequest->reviewed_at)->not->toBeNull();
});

test('resolving a request does not itself change the 201 file', function () {
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);
    $employee->pdsRecord()->update(['surname' => 'Unchanged']);
    $admin = User::factory()->create(['is_admin' => true]);

    $changeRequest = $employee->changeRequests()->create([
        'requested_by' => $employee->user_id,
        'body' => 'Please correct my surname to Santos.',
        'status' => ChangeRequestStatus::Pending,
    ]);

    $this->actingAs($admin)->put(route('admin.change-requests.update', $changeRequest), [
        'status' => ChangeRequestStatus::Completed->value,
    ])->assertSessionHasNoErrors();

    // HR edits the file deliberately and separately; marking a request done
    // must never imply an edit that nobody made.
    expect($employee->pdsRecord()->fresh()->surname)->toBe('Unchanged');
});

test('non-admins cannot reach the change request queue', function () {
    $employee = Employee::factory()->create();

    $this->actingAs($employee->user)
        ->get(route('admin.change-requests.index'))
        ->assertForbidden();
});

test('deleting a request removes its attachment', function () {
    Storage::fake('local');
    $employee = Employee::factory()->create(['file_submitted_at' => now()]);

    $this->actingAs($employee->user)->post(route('my.change-requests.store'), [
        'body' => 'Please update my emergency contact number.',
        'attachment' => UploadedFile::fake()->create('note.pdf', 20, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $changeRequest = $employee->changeRequests()->sole();
    $path = $changeRequest->attachment_path;

    $changeRequest->delete();

    Storage::disk('local')->assertMissing($path);
});
