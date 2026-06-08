<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('an admin sees the HR dashboard with workforce stats', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('hr')
            ->has('stats')
            ->has('analytics'),
        );
});

test('a staff member sees the self-service dashboard with a time clock', function () {
    $staff = User::factory()->staff()->create();
    $staff->employee()->create([]);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('staff/Dashboard')
            ->has('today')
            ->has('leaveSummary'),
        );
});
