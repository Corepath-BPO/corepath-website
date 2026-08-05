<?php

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationStatus;
use App\Enums\Module;
use App\Models\Consultation;
use App\Models\User;
use Database\Seeders\ConsultationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the sample leads cover every stage of the pipeline', function () {
    User::factory()->create(['is_admin' => true, 'module_access' => [Module::Company->value]]);

    $this->seed(ConsultationSeeder::class);

    // A sample that only shows New leads would demonstrate none of the queue.
    expect(Consultation::query()->pluck('status')->unique()->values()->all())
        ->toEqualCanonicalizing(ConsultationStatus::cases());
});

test('the sample leaves work visibly owed on the queue', function () {
    User::factory()->create(['is_admin' => true, 'module_access' => [Module::Company->value]]);

    $this->seed(ConsultationSeeder::class);

    // Overdue, due today, and unclaimed are the three states the queue exists
    // to surface, so the sample has to contain all of them.
    expect(Consultation::query()->dueForFollowUp()->count())->toBeGreaterThan(0)
        ->and(Consultation::query()->whereDate('follow_up_at', today())->count())->toBeGreaterThan(0)
        ->and(Consultation::query()->whereNull('assigned_to')->count())->toBeGreaterThan(0);
});

test('every sample address is unroutable', function () {
    User::factory()->create(['is_admin' => true, 'module_access' => [Module::Company->value]]);

    $this->seed(ConsultationSeeder::class);

    // @example.com is reserved by RFC 2606 and can never receive mail, so a
    // stray notification cannot reach a stranger.
    expect(Consultation::query()->pluck('email')->every(
        fn (string $email): bool => str_ends_with($email, '@example.com'),
    ))->toBeTrue();
});

test('re-seeding refreshes the sample instead of stacking it up', function () {
    User::factory()->create(['is_admin' => true, 'module_access' => [Module::Company->value]]);

    $this->seed(ConsultationSeeder::class);
    $first = Consultation::count();
    $notes = DB::table('consultation_notes')->count();

    $this->seed(ConsultationSeeder::class);

    expect(Consultation::count())->toBe($first)
        ->and(DB::table('consultation_notes')->count())->toBe($notes);
});

test('a worked sample lead reads as a real history', function () {
    $owner = User::factory()->create([
        'name' => 'Rita Flores',
        'is_admin' => true,
        'module_access' => [Module::Company->value],
    ]);

    $this->seed(ConsultationSeeder::class);

    $lead = Consultation::where('status', ConsultationStatus::Won)->first();
    $descriptions = $lead->activities()->get()->map->description()->all();

    expect($lead->owner->is($owner))->toBeTrue()
        ->and($lead->notes)->not->toBeEmpty()
        ->and($descriptions)->toContain('Assigned to Rita Flores')
        ->and($descriptions)->toContain('Status changed from New to Won')
        ->and($lead->activities()->where('action', ConsultationEvent::Submitted)->count())->toBe(1);
});

test('the sample still works with nobody to own it', function () {
    // A fresh install has no Company admins yet, and a seeder that fataled
    // there would be one nobody could use to look at the feature.
    $this->seed(ConsultationSeeder::class);

    expect(Consultation::count())->toBeGreaterThan(0)
        ->and(Consultation::query()->whereNotNull('assigned_to')->count())->toBe(0);
});
