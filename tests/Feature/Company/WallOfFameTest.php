<?php

use App\Enums\AwardType;
use App\Models\Award;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('visitors see published awards, newest first', function () {
    Award::factory()->create([
        'recipient_name' => 'Maria Santos',
        'awarded_on' => '2026-07-01',
    ]);
    Award::factory()->create([
        'recipient_name' => 'Joel Ramirez',
        'awarded_on' => '2026-06-01',
    ]);
    Award::factory()->internal()->create(['recipient_name' => 'Not Announced Yet']);

    $this
        ->get(route('wall-of-fame'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/WallOfFame')
            ->where('latest.name', 'Maria Santos')
            ->where('latest.period', 'July 2026')
            ->where('total', 2)
            ->has('years', 1)
            ->where('years.0.awards.0.name', 'Joel Ramirez')
        );
});

test('an internal award never reaches the public page', function () {
    Award::factory()->internal()->create(['recipient_name' => 'Kept Inside']);

    $this
        ->get(route('wall-of-fame'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('latest', null)
            ->where('total', 0)
        );
});

test('a one-off award shows the name it was given', function () {
    Award::factory()->type(AwardType::Other)->create([
        'custom_title' => 'Top Performer, Q3',
        'awarded_on' => '2026-09-30',
    ]);

    $this
        ->get(route('wall-of-fame'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('latest.title', 'Top Performer, Q3')
            // Not a monthly award, so the exact date is printed.
            ->where('latest.period', 'Sep 30, 2026')
        );
});

test('the dashboard shows the current honoree', function () {
    $staff = User::factory()->staff()->create();

    Award::factory()->create([
        'recipient_name' => 'Maria Santos',
        'awarded_on' => '2026-07-01',
    ]);

    $this
        ->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('honoree.name', 'Maria Santos')
            ->where('honoree.title', 'Employee of the Month')
        );
});

test('staff see an internal award on their dashboard', function () {
    $staff = User::factory()->staff()->create();

    // Internal means "not on the public website", not "hidden from everyone" --
    // the recognition still belongs in front of the recipient's colleagues.
    Award::factory()->internal()->create([
        'recipient_name' => 'Joel Ramirez',
        'awarded_on' => '2026-08-01',
    ]);

    $this
        ->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('honoree.name', 'Joel Ramirez')
            ->where('honoree.is_public', false)
        );

    // ...and it stays off the public page.
    $this
        ->get(route('wall-of-fame'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('latest', null));
});

test('hr decides whether an award is public when they write it', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'recipient_name' => 'Maria Santos',
            'recipient_title' => 'Accounting Associate',
            'type' => AwardType::EmployeeOfTheMonth->value,
            'awarded_on' => '2026-07-01',
            'citation' => 'Carried the month-end close on her own.',
            'consent_confirmed' => true,
            'is_published' => true,
        ])
        ->assertRedirect(route('admin.awards.index'));

    $award = Award::sole();

    expect($award->is_published)->toBeTrue()
        ->and($award->published_at)->not->toBeNull()
        ->and($award->statusLabel())->toBe('Public');
});

test('an award left internal stays off the public page', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'recipient_name' => 'Maria Santos',
            'type' => AwardType::EmployeeOfTheMonth->value,
            'awarded_on' => '2026-07-01',
            'consent_confirmed' => true,
        ]);

    $award = Award::sole();

    expect($award->is_published)->toBeFalse()
        ->and($award->published_at)->toBeNull()
        ->and($award->statusLabel())->toBe('Internal only');
});

test('an award cannot be made public without consent', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'recipient_name' => 'Maria Santos',
            'type' => AwardType::EmployeeOfTheMonth->value,
            'awarded_on' => '2026-07-01',
            'consent_confirmed' => false,
            'is_published' => true,
        ]);

    expect(Award::sole()->is_published)->toBeFalse();
});

test('the site managers cannot publish an award without consent either', function () {
    $site = User::factory()->withModules(['company'])->create();
    $award = Award::factory()->internal()->withoutConsent()->create();

    $this
        ->actingAs($site)
        ->post(route('admin.wall-of-fame.publish', $award));

    expect($award->refresh()->is_published)->toBeFalse();
});

test('withdrawing consent takes a published award down', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    $award = Award::factory()->create(['recipient_name' => 'Maria Santos']);

    $this
        ->actingAs($hr)
        ->put(route('admin.awards.update', $award), [
            'recipient_name' => 'Maria Santos',
            'type' => $award->type->value,
            'awarded_on' => $award->awarded_on->toDateString(),
            'consent_confirmed' => false,
            // Even asked for explicitly, consent is what decides it.
            'is_published' => true,
        ]);

    expect($award->refresh()->is_published)->toBeFalse()
        ->and($award->consent_confirmed)->toBeFalse()
        ->and($award->published_at)->toBeNull();
});

test('picking a staff member snapshots their name and role', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    $employee = Employee::factory()->create();
    $employee->user->update(['name' => 'Maria Santos']);

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'employee_id' => $employee->id,
            'type' => AwardType::StarOfTheMonth->value,
            'awarded_on' => '2026-07-01',
            'consent_confirmed' => true,
        ]);

    $award = Award::sole();

    expect($award->employee_id)->toBe($employee->id)
        ->and($award->recipient_name)->toBe('Maria Santos');

    // A later rename does not rewrite the award.
    $employee->user->update(['name' => 'Maria Santos-Cruz']);

    expect($award->refresh()->recipient_name)->toBe('Maria Santos');
});

test('an award needs someone to be for', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'type' => AwardType::EmployeeOfTheMonth->value,
            'awarded_on' => '2026-07-01',
        ])
        ->assertSessionHasErrors('recipient_name');
});

test('a one-off award must be named', function () {
    $hr = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'recipient_name' => 'Maria Santos',
            'type' => AwardType::Other->value,
            'awarded_on' => '2026-07-01',
        ])
        ->assertSessionHasErrors('custom_title');
});

test('a photo uploaded for an award wins over the staff photo', function () {
    Storage::fake('public');
    $hr = User::factory()->withModules(['hr'])->create();
    $employee = Employee::factory()->create();
    $employee->user->update(['photo_path' => '/storage/staff-photos/existing.webp']);

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'employee_id' => $employee->id,
            'type' => AwardType::EmployeeOfTheMonth->value,
            'awarded_on' => '2026-07-01',
            'photo' => UploadedFile::fake()->image('ceremony.jpg', 600, 600),
            'consent_confirmed' => true,
        ]);

    $award = Award::sole();

    expect($award->photo_path)->not->toBeNull()
        ->and($award->photo())->toBe($award->photo_path);

    // Removing it falls back to the staff photo rather than to nothing.
    $this
        ->actingAs($hr)
        ->put(route('admin.awards.update', $award), [
            'employee_id' => $employee->id,
            'recipient_name' => $award->recipient_name,
            'type' => $award->type->value,
            'awarded_on' => $award->awarded_on->toDateString(),
            'remove_photo' => true,
            'consent_confirmed' => true,
            'is_published' => true,
        ]);

    expect($award->refresh()->photo_path)->toBeNull()
        ->and($award->photo())->toBe('/storage/staff-photos/existing.webp');
});

test('the site page separates what is public from what is internal', function () {
    $site = User::factory()->withModules(['company'])->create();

    Award::factory()->create(['recipient_name' => 'Published Person']);
    Award::factory()->internal()->create(['recipient_name' => 'Internal Person']);

    $this
        ->actingAs($site)
        ->get(route('admin.wall-of-fame.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/wall-of-fame/Index')
            ->has('published', 1)
            ->where('published.0.recipient_name', 'Published Person')
            ->has('internal', 1)
            ->where('internal.0.recipient_name', 'Internal Person')
        );
});

test('the website team cannot write awards and hr cannot publish them', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    $site = User::factory()->withModules(['company'])->create();
    $award = Award::factory()->internal()->create();

    $this->actingAs($site)->get(route('admin.awards.index'))->assertForbidden();
    $this->actingAs($hr)->get(route('admin.wall-of-fame.index'))->assertForbidden();
    $this->actingAs($hr)->post(route('admin.wall-of-fame.publish', $award))->assertForbidden();

    expect($award->refresh()->is_published)->toBeFalse();
});

test('staff cannot reach either admin page', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)->get(route('admin.awards.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('admin.wall-of-fame.index'))->assertForbidden();
});

test('taking an award down keeps it for hr', function () {
    $site = User::factory()->withModules(['company'])->create();
    $award = Award::factory()->create();

    $this
        ->actingAs($site)
        ->post(route('admin.wall-of-fame.unpublish', $award));

    expect($award->refresh()->is_published)->toBeFalse()
        ->and(Award::count())->toBe(1);
});

test('deleting an award removes its photo', function () {
    Storage::fake('public');
    $hr = User::factory()->withModules(['hr'])->create();

    $this
        ->actingAs($hr)
        ->post(route('admin.awards.store'), [
            'recipient_name' => 'Maria Santos',
            'type' => AwardType::EmployeeOfTheMonth->value,
            'awarded_on' => '2026-07-01',
            'photo' => UploadedFile::fake()->image('ceremony.jpg', 600, 600),
            'consent_confirmed' => true,
        ]);

    $award = Award::sole();
    $path = $award->photo_path;

    $this->actingAs($hr)->delete(route('admin.awards.destroy', $award));

    expect(Award::count())->toBe(0);
    Storage::disk('public')->assertMissing(ltrim(str_replace('/storage/', '', (string) $path), '/'));
});

test('the recipient picker lists staff by legal name but keeps the everyday name for the award', function () {
    $hr = User::factory()->withModules(['hr'])->create();
    $zamora = Employee::factory()->create();
    $zamora->user->update(['name' => 'Ana Zamora']);
    $zamora->pds()->create(['surname' => 'Zamora', 'first_name' => 'Ana', 'middle_name' => 'Reyes']);
    $delaCruz = Employee::factory()->create();
    $delaCruz->user->update(['name' => 'Juan dela Cruz']);
    $delaCruz->pds()->create(['surname' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_name' => 'Santos', 'name_extension' => 'Jr']);

    $this->actingAs($hr)
        ->get(route('admin.awards.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('employees.0.display_name', 'DELA CRUZ, JUAN SANTOS JR')
            ->where('employees.0.name', 'Juan dela Cruz')
            ->where('employees.1.display_name', 'ZAMORA, ANA REYES'));
});
