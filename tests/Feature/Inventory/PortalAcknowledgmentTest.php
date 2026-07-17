<?php

use App\Enums\IssuanceStatus;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

const SIGNATURE_PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

function employeeUser(): User
{
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    return $user->fresh();
}

test('an employee sees their own issuances', function () {
    $user = employeeUser();
    Issuance::factory()->create(['employee_id' => $user->employee->id]);
    Issuance::factory()->create();

    $this->actingAs($user)
        ->get(route('my-assets'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('MyAssets')
            ->has('issuances', 1),
        );
});

test('the pending agreement count is shared to the frontend', function () {
    $user = employeeUser();
    Issuance::factory()->create([
        'employee_id' => $user->employee->id,
        'status' => IssuanceStatus::Pending,
    ]);
    Issuance::factory()->acknowledged()->create(['employee_id' => $user->employee->id]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingAgreements', 1));
});

test('an employee can acknowledge a pending issuance', function () {
    Storage::fake('local');
    $user = employeeUser();
    $issuance = Issuance::factory()->create([
        'employee_id' => $user->employee->id,
        'status' => IssuanceStatus::Pending,
    ]);
    IssuanceItem::factory()->create(['issuance_id' => $issuance->id]);

    $this->actingAs($user)
        ->post(route('my-assets.acknowledge', $issuance), ['signature' => SIGNATURE_PNG])
        ->assertRedirect(route('my-assets'));

    $issuance->refresh();
    expect($issuance->status)->toBe(IssuanceStatus::Acknowledged)
        ->and($issuance->employee_signed_at)->not->toBeNull()
        ->and($issuance->employee_signature_path)->not->toBeNull();

    Storage::disk('local')->assertExists($issuance->employee_signature_path);
});

test('acknowledgment requires a signature', function () {
    $user = employeeUser();
    $issuance = Issuance::factory()->create([
        'employee_id' => $user->employee->id,
        'status' => IssuanceStatus::Pending,
    ]);

    $this->actingAs($user)
        ->post(route('my-assets.acknowledge', $issuance), [])
        ->assertSessionHasErrors('signature');
});

test('an employee cannot acknowledge another employee issuance', function () {
    $user = employeeUser();
    $other = Issuance::factory()->create(['status' => IssuanceStatus::Pending]);

    $this->actingAs($user)
        ->post(route('my-assets.acknowledge', $other), ['signature' => SIGNATURE_PNG])
        ->assertForbidden();
});

test('an already acknowledged issuance cannot be re-signed', function () {
    $user = employeeUser();
    $issuance = Issuance::factory()->acknowledged()->create([
        'employee_id' => $user->employee->id,
    ]);

    $this->actingAs($user)
        ->post(route('my-assets.acknowledge', $issuance), ['signature' => SIGNATURE_PNG])
        ->assertForbidden();
});
