<?php

use App\Enums\ConsultationRequestType;
use App\Enums\MarketingTool;
use App\Mail\NewConsultationMail;
use App\Mail\ToolResultsMail;
use App\Models\Consultation;
use App\Models\ToolUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function readinessRun(array $overrides = []): array
{
    return [
        'tool' => 'readiness_assessment',
        'results' => ['answers' => array_fill(0, 10, 'yes')],
        'score' => 18,
        'band' => 'Ready to Build',
        ...$overrides,
    ];
}

/**
 * Nothing here identifies the visitor. Gating a ten-question assessment behind
 * an email is the fastest way to stop people finishing it, so the run is
 * recorded anonymously and the aggregate is what it buys.
 */
test('a readiness run is recorded without asking who ran it', function () {
    $response = $this->postJson(route('tools.usage.store'), readinessRun());

    $response->assertOk();

    $usage = ToolUsage::sole();

    expect($usage->tool)->toBe(MarketingTool::ReadinessAssessment)
        ->and($usage->score)->toBe(18)
        ->and($usage->band)->toBe('Ready to Build')
        ->and($usage->results['answers'])->toHaveCount(10)
        ->and($usage->consultation_id)->toBeNull();

    // The token comes back so the browser can update this run rather than
    // logging a second one when an answer changes.
    expect($response->json('token'))->toBe($usage->token);
});

test('changing an answer updates the run instead of logging another', function () {
    $token = $this->postJson(route('tools.usage.store'), readinessRun())->json('token');

    $this->postJson(route('tools.usage.store'), readinessRun([
        'token' => $token,
        'score' => 11,
        'band' => 'Nearly Ready',
    ]))->assertOk();

    expect(ToolUsage::count())->toBe(1);
    expect(ToolUsage::sole())
        ->score->toBe(11)
        ->band->toBe('Nearly Ready');
});

test('a calculator run records what was modelled', function () {
    $this->postJson(route('tools.usage.store'), [
        'tool' => 'savings_calculator',
        'estimated_annual_savings' => 47250,
        'results' => [
            'role' => 'Dispatcher',
            'wage' => 28,
            'corepath_rate' => 12,
            'us_cost' => 72000,
            'offshore_cost' => 24750,
        ],
    ])->assertOk();

    $usage = ToolUsage::sole();

    expect($usage->tool)->toBe(MarketingTool::SavingsCalculator)
        ->and((float) $usage->estimated_annual_savings)->toBe(47250.0)
        ->and($usage->results['role'])->toBe('Dispatcher');
});

test('a run of something that is not one of the tools is refused', function () {
    $this->postJson(route('tools.usage.store'), [
        'tool' => 'crystal_ball',
        'results' => ['answers' => []],
    ])->assertStatus(422);

    expect(ToolUsage::count())->toBe(0);
});

/**
 * The figures are computed in the browser and taken at face value, so the
 * ranges are what stop a malformed payload poisoning an average.
 */
test('an impossible score is refused', function () {
    $this->postJson(route('tools.usage.store'), readinessRun(['score' => 900]))
        ->assertStatus(422);

    expect(ToolUsage::count())->toBe(0);
});

test('asking for your results by email creates a lead and sends them', function () {
    Mail::fake();

    $usage = ToolUsage::factory()->create(['score' => 18, 'band' => 'Ready to Build']);

    $this
        ->from(route('contact'))
        ->post(route('tools.usage.results', $usage->token), [
            'first_name' => 'Dana',
            'last_name' => 'Reyes',
            'email' => 'dana@acme.com',
            'company' => 'Acme Roofing',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('contact'));

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::ReadinessAssessment)
        ->and($lead->name)->toBe('Dana Reyes')
        // The score is written onto the lead, so the queue reads as a sentence
        // rather than as a foreign key.
        ->and($lead->message)->toContain('18/20')
        ->and($usage->refresh()->consultation_id)->toBe($lead->id);

    Mail::assertSent(NewConsultationMail::class);
    Mail::assertQueued(
        ToolResultsMail::class,
        fn (ToolResultsMail $mail) => $mail->hasTo('dana@acme.com'),
    );
});

test('the results email carries the score it is reporting', function () {
    $usage = ToolUsage::factory()->create(['score' => 12, 'band' => 'Nearly Ready']);
    $lead = Consultation::factory()->create(['name' => 'Dana Reyes']);

    $html = (new ToolResultsMail($usage, $lead))->render();

    expect($html)
        ->toContain('12')
        ->toContain('Nearly Ready')
        ->toContain('Dana');
});

/**
 * The run stays anonymous right up until somebody puts their name to a form.
 * At that point the score is the most useful thing on the whole lead.
 */
test('a consultation claims whatever the visitor ran beforehand', function () {
    Mail::fake();

    $token = $this->postJson(route('tools.usage.store'), readinessRun())->json('token');

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), consultationPayload(['tool_tokens' => [$token]]))
        ->assertSessionHasNoErrors();

    $lead = Consultation::sole();

    expect(ToolUsage::sole()->consultation_id)->toBe($lead->id);
});

test('the scorecard and profiles forms claim tool runs too', function () {
    Mail::fake();

    $token = $this->postJson(route('tools.usage.store'), readinessRun())->json('token');

    $this->post(route('role-scorecard.store'), [
        'first_name' => 'Dana',
        'last_name' => 'Reyes',
        'email' => 'dana@acme.com',
        'company' => 'Acme Roofing',
        'position_wanted' => 'Estimator',
        'industry' => 'construction',
        'tool_tokens' => [$token],
    ])->assertSessionHasNoErrors();

    expect(ToolUsage::sole()->consultation_id)->toBe(Consultation::sole()->id);
});

test('a token that is not a real run is ignored rather than fatal', function () {
    Mail::fake();

    $this
        ->from(route('contact'))
        ->post(route('contact.store'), consultationPayload([
            'tool_tokens' => [(string) Str::uuid(), 'not-a-uuid'],
        ]))
        ->assertSessionHasNoErrors();

    expect(Consultation::count())->toBe(1);
});

/**
 * A run already attached to a lead is finished history: a tab left open must
 * not rewrite what the client actually submitted.
 */
test('a claimed run cannot be rewritten by a stale tab', function () {
    Mail::fake();

    $token = $this->postJson(route('tools.usage.store'), readinessRun())->json('token');

    $this->post(route('contact.store'), consultationPayload(['tool_tokens' => [$token]]));

    $this->postJson(route('tools.usage.store'), readinessRun([
        'token' => $token,
        'score' => 2,
        'band' => 'Preparation Recommended',
    ]))->assertOk();

    // The claimed run keeps its result, and the late edit lands as its own.
    expect(ToolUsage::query()->whereNotNull('consultation_id')->sole()->score)->toBe(18);
    expect(ToolUsage::count())->toBe(2);
});

test('admins can read the usage log and the band split', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    ToolUsage::factory()->count(3)->create(['score' => 18, 'band' => 'Ready to Build']);
    ToolUsage::factory()->create(['score' => 12, 'band' => 'Nearly Ready']);
    ToolUsage::factory()->savings()->create(['estimated_annual_savings' => 40000]);

    $this
        ->actingAs($admin)
        ->get(route('admin.tool-usage.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/tool-usage/Index')
            ->has('runs.data', 5)
            ->where('summary.readiness_runs', 4)
            ->where('summary.savings_runs', 1)
            ->where('summary.total', 5)
            ->where('summary.converted', 0)
            ->where('summary.bands.Ready to Build', 3)
            ->where('summary.bands.Nearly Ready', 1)
        );
});

test('the usage log can be filtered to one tool', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    ToolUsage::factory()->count(2)->create();
    ToolUsage::factory()->savings()->create();

    $this
        ->actingAs($admin)
        ->get(route('admin.tool-usage.index', ['tool' => 'savings_calculator']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('runs.data', 1)
            ->where('runs.data.0.tool', 'savings_calculator')
        );
});

test('an admin without the company module cannot read the usage log', function () {
    $admin = User::factory()->admin()->withModules(['hr'])->create();

    $this->actingAs($admin)->get(route('admin.tool-usage.index'))->assertForbidden();
});
