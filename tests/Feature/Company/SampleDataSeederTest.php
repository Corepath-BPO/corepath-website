<?php

use App\Models\Award;
use App\Models\CompanyPolicy;
use App\Models\CompanyProfile;
use App\Models\User;
use Database\Seeders\CompanyPolicySeeder;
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
