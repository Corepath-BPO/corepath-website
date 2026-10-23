<?php

use App\Enums\DisciplinaryAction;
use App\Enums\SuspensionLength;
use App\Models\Award;
use App\Models\CompanyPolicy;
use App\Models\CompanyProfile;
use App\Models\DisciplinaryRecord;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\CompanyPolicySeeder;
use Database\Seeders\DisciplinaryRecordSeeder;
use Database\Seeders\WallOfFameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the policy seeder publishes a starter handbook', function () {
    $this->seed(CompanyPolicySeeder::class);

    expect(CompanyPolicy::count())->toBe(10)
        ->and(CompanyPolicy::published()->count())->toBe(10)
        ->and(CompanyProfile::current()->hasContent())->toBeTrue()
        ->and(CompanyPolicy::pluck('slug')->unique())->toHaveCount(10);
});

test('the policy seeder leaves a handbook that already exists alone', function () {
    CompanyPolicy::factory()->create(['title' => 'Written by hand']);

    $this->seed(CompanyPolicySeeder::class);

    expect(CompanyPolicy::count())->toBe(1);
});

test('the wall of fame seeder leaves one award internal', function () {
    User::factory()->admin()->create();

    $this->seed(WallOfFameSeeder::class);

    expect(Award::count())->toBe(6)
        ->and(Award::published()->count())->toBe(5)
        ->and(Award::whereNull('published_at')->count())->toBe(1);
});

test('the discipline seeder covers both acknowledged and not', function () {
    // Both states have to be present: the employee's prompt and the sidebar
    // badge only appear when something is unacknowledged, and a seeder that
    // acknowledged everything would leave them untestable by hand.
    User::factory()->withModules(['hr'])->create();
    Employee::factory()->count(2)->create();

    $this->seed(DisciplinaryRecordSeeder::class);

    expect(DisciplinaryRecord::count())->toBe(5)
        ->and(DisciplinaryRecord::whereNull('acknowledged_at')->count())->toBe(2)
        ->and(DisciplinaryRecord::whereNotNull('acknowledged_at')->count())->toBe(3)
        // The severity colours and the day count only show on a suspension.
        ->and(DisciplinaryRecord::where('action', DisciplinaryAction::Suspension)->value('suspension_length'))->toBe(SuspensionLength::OneToThreeDays);
});

test('the discipline seeder leaves records that already exist alone', function () {
    Employee::factory()->create();
    DisciplinaryRecord::factory()->create();

    $this->seed(DisciplinaryRecordSeeder::class);

    expect(DisciplinaryRecord::count())->toBe(1);
});

test('the discipline seeder skips quietly when there is nobody to file against', function () {
    $this->seed(DisciplinaryRecordSeeder::class);

    expect(DisciplinaryRecord::count())->toBe(0);
});
