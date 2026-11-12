<?php

use App\Models\User;
use App\Support\HolidayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('it computes fixed and floating holidays for a month', function () {
    $holidays = collect(HolidayService::forMonth(Carbon::create(2026, 5, 1)));
    $dates = $holidays->pluck('date')->all();

    // PH Labor Day (fixed) and US Memorial Day (last Monday of May 2026 = the 25th).
    expect($dates)->toContain('2026-05-01')
        ->and($dates)->toContain('2026-05-25');
});

test('it computes nth-weekday holidays like Thanksgiving', function () {
    $dates = collect(HolidayService::forMonth(Carbon::create(2026, 11, 1)))
        ->pluck('date')
        ->all();

    // 4th Thursday of November 2026 is the 26th.
    expect($dates)->toContain('2026-11-26');
});

test('the calendar page includes holidays', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.hr.calendar', ['month' => '2026-12']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/hr/Calendar')
            ->has('holidays'),
        );
});

test('the dashboard exposes upcoming holidays', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('upcomingHolidays'));
});

test('the day after Thanksgiving follows Thanksgiving even when the month starts on a Friday', function () {
    // November 2024 starts on a Friday: Thanksgiving is the 28th, so the 4th Friday (the 22nd) would be wrong.
    $dates = collect(HolidayService::forMonth(Carbon::create(2024, 11, 1)))
        ->where('country', 'US')
        ->pluck('date', 'name');

    expect($dates['Thanksgiving Day'])->toBe('2024-11-28')
        ->and($dates['Day after Thanksgiving'])->toBe('2024-11-29');
});
