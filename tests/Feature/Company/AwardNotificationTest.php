<?php

use App\Models\Award;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('the newest award is shared with the header bell', function () {
    $user = User::factory()->staff()->create();
    Award::factory()->create([
        'recipient_name' => 'Maria Santos',
        'awarded_on' => '2026-08-01',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('awardFeed.recipient', 'Maria Santos')
            ->where('awardFeed.period', 'August 2026')
            ->where('awardFeed.is_public', true)
            ->where('awardFeed.is_mine', false),
        );
});

test('an award stops being news once it is a month old', function () {
    $user = User::factory()->staff()->create();
    Award::factory()->create(['created_at' => now()->subDays(31)]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('awardFeed', null));
});

test('only the current honoree is news, not a backfilled older award', function () {
    $user = User::factory()->staff()->create();
    // Both typed in today, but one covers a month long past. The bell leads
    // with the wall's newest, and history is not news.
    Award::factory()->create(['awarded_on' => '2026-08-01', 'recipient_name' => 'Maria Santos']);
    Award::factory()->create(['awarded_on' => '2024-02-01', 'recipient_name' => 'Older Award']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('awardFeed.recipient', 'Maria Santos'));
});

test('the recipient is told it is theirs', function () {
    $employee = Employee::factory()->create();
    Award::factory()->create(['employee_id' => $employee->id]);

    $this->actingAs($employee->user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('awardFeed.is_mine', true));
});

test('an award kept off the public site still reaches the bell', function () {
    $user = User::factory()->staff()->create();
    Award::factory()->internal()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('awardFeed.is_public', false)
            ->has('awardFeed.recipient'),
        );
});

test('there is nothing to share before the first award', function () {
    $user = User::factory()->staff()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('awardFeed', null));
});
