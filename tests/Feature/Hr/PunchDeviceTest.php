<?php

use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Timesheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(function () {
    Carbon::setTestNow();
});

const CHROME_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36';
const SAFARI_IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
const SAFARI_IPAD = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/604.1';

it('records the device and ip on punch in', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->withHeaders(['User-Agent' => CHROME_WINDOWS])
        ->post(route('time-clock.punch-in'));

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->clock_in_device_type)->toBe('Desktop')
        ->and($entry->clock_in_device)->toBe('Chrome on Windows')
        ->and($entry->clock_in_ip)->not->toBeNull();
});

it('records the device separately on punch out', function (): void {
    $staff = User::factory()->staff()->create();

    Carbon::setTestNow('2026-07-10 08:00:00');
    $this->actingAs($staff)
        ->withHeaders(['User-Agent' => CHROME_WINDOWS])
        ->post(route('time-clock.punch-in'));

    // Punched out from a phone after leaving the office.
    Carbon::setTestNow('2026-07-10 17:00:00');
    $this->actingAs($staff)
        ->withHeaders(['User-Agent' => SAFARI_IPHONE])
        ->post(route('time-clock.punch-out'));

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->clock_in_device_type)->toBe('Desktop')
        ->and($entry->clock_out_device_type)->toBe('Mobile')
        ->and($entry->clock_out_device)->toBe('Safari on iOS');
});

it('classifies a tablet as a tablet, not a phone', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->withHeaders(['User-Agent' => SAFARI_IPAD])
        ->post(route('time-clock.punch-in'));

    expect(TimeEntry::where('user_id', $staff->id)->firstOrFail()->clock_in_device_type)
        ->toBe('Tablet');
});

it('falls back to Unknown when no user agent is sent', function (): void {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->withHeaders(['User-Agent' => ''])
        ->post(route('time-clock.punch-in'));

    $entry = TimeEntry::where('user_id', $staff->id)->firstOrFail();

    expect($entry->clock_in_device_type)->toBe('Unknown')
        ->and($entry->clock_in_device)->toBe('Unknown device');
});

it('summarises punch-in devices by share', function (): void {
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->count(3)->create([
        'work_date' => '2026-07-13',
        'clock_in_device_type' => 'Desktop',
    ]);
    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-14',
        'clock_in_device_type' => 'Mobile',
    ]);

    $sheet = Timesheet::forUser($staff, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['devices'])->toHaveCount(2)
        ->and($sheet['devices'][0])->toBe(['type' => 'Desktop', 'count' => 3, 'share' => '75.0%'])
        ->and($sheet['devices'][1])->toBe(['type' => 'Mobile', 'count' => 1, 'share' => '25.0%']);
});

it('leaves the device summary empty for punches recorded before capture existed', function (): void {
    $staff = User::factory()->staff()->create();

    TimeEntry::factory()->for($staff)->create([
        'work_date' => '2026-07-13',
        'clock_in_device_type' => null,
    ]);

    $sheet = Timesheet::forUser($staff, Carbon::parse('2026-07-12'), Carbon::parse('2026-07-25'));

    expect($sheet['devices'])->toBe([])
        ->and($sheet['weeks'][0]['shifts'][0]['device_in'])->toBeNull();
});
