<?php

use App\Models\Account;
use App\Models\Employee;
use App\Models\Issuance;
use App\Models\JobPosting;
use App\Models\LeaveRequest;
use App\Models\TimeEntry;

/**
 * Date-only columns must serialize as Y-m-d.
 *
 * A bare 'date' cast JSON-encodes to a UTC ISO string, which native date
 * inputs reject outright. Worse, the conversion shifts the day: the app runs
 * in Asia/Manila (UTC+8), so midnight becomes 16:00 on the date before.
 * Controllers currently paper over this by calling ->toDateString() by hand,
 * but the cast is what makes it safe when one forgets.
 */
it('has no bare date casts left on any model', function (): void {
    $offenders = collect(glob(app_path('Models/*.php')))
        ->filter(fn (string $path): bool => (bool) preg_match(
            "/=> 'date',/",
            (string) file_get_contents($path),
        ))
        ->map(fn (string $path): string => basename($path))
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

it('serializes an employee hire date as Y-m-d', function (): void {
    $employee = Employee::factory()->create(['hire_date' => '2020-03-01']);

    expect($employee->fresh()->toArray()['hire_date'])->toBe('2020-03-01');
});

it('serializes leave request dates as Y-m-d', function (): void {
    $leave = LeaveRequest::factory()->create([
        'start_date' => '2026-01-05',
        'end_date' => '2026-01-09',
    ]);

    $encoded = json_decode(json_encode($leave->fresh()), true);

    expect($encoded['start_date'])->toBe('2026-01-05')
        ->and($encoded['end_date'])->toBe('2026-01-09');
});

it('serializes account, issuance and posting dates as Y-m-d', function (): void {
    $account = Account::factory()->create(['date_granted' => '2024-06-15']);
    $issuance = Issuance::factory()->create(['issued_date' => '2024-07-20']);
    $posting = JobPosting::factory()->create(['closes_at' => '2026-12-31']);

    expect($account->fresh()->toArray()['date_granted'])->toBe('2024-06-15')
        ->and($issuance->fresh()->toArray()['issued_date'])->toBe('2024-07-20')
        ->and($posting->fresh()->toArray()['closes_at'])->toBe('2026-12-31');
});

it('serializes a time entry work date as Y-m-d', function (): void {
    $entry = TimeEntry::factory()->create(['work_date' => '2026-02-14']);

    expect($entry->fresh()->toArray()['work_date'])->toBe('2026-02-14');
});

it('still exposes casts as Carbon when read directly', function (): void {
    $employee = Employee::factory()->create(['hire_date' => '2020-03-01']);

    expect($employee->fresh()->hire_date)->toBeInstanceOf(DateTimeInterface::class)
        ->and($employee->fresh()->hire_date->toDateString())->toBe('2020-03-01');
});
