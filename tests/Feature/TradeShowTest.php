<?php

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'events.show' => [
            ...config('events.show'),
            'published' => true,
            'starts_on' => '2027-02-02',
            'ends_on' => '2027-02-04',
            'banner_from' => '2027-01-05',
            'follow_up_until' => '2027-03-06',
            'booth' => null,
            'venue' => null,
            'offer' => null,
        ],
    ]);
});

/**
 * @return array<string, mixed>
 */
function showLead(array $overrides = []): array
{
    return [
        'first_name' => 'Dana',
        'last_name' => 'Builder',
        'email' => 'dana@homes.example',
        'company' => 'Ridge Line Homes',
        'position_wanted' => 'Estimator / Takeoffs',
        'meeting' => 'booth',
        ...$overrides,
    ];
}

test('the show page renders the show, its roles and its form', function () {
    $this->travelTo('2026-10-28');

    $this->get(route('trade-show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/TradeShow')
            ->where('show.short_name', 'IBS 2027')
            ->where('show.dates', 'Feb 2–4, 2027')
            ->where('phase', 'upcoming')
            ->has('show.roles')
            ->has('meetingOptions', 2));
});

test('the booth, venue and offer stay hidden until they are filled in', function () {
    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('show.booth', null)
            ->where('show.venue', null)
            ->where('show.offer', null));

    config(['events.show.booth' => 'W1234', 'events.show.offer' => ['heading' => 'Free sample takeoff', 'text' => 'One plan set, on us.']]);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('show.booth', 'W1234')
            ->where('show.offer.heading', 'Free sample takeoff'));
});

test('the page speaks to the show as it stands: before, during, after', function (string $today, string $phase, int $meetingOptions) {
    $this->travelTo($today);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('phase', $phase)
            ->has('meetingOptions', $meetingOptions));
})->with([
    'before' => ['2027-01-20', 'upcoming', 2],
    'during' => ['2027-02-03', 'live', 2],
    // Nobody can meet at a booth that has been packed away.
    'after' => ['2027-02-10', 'past', 1],
]);

test('the banner runs from its start date until the follow-up ends', function (string $today, ?string $phase) {
    $this->travelTo($today);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $phase === null
            ? $page->where('tradeShowBanner', null)
            : $page->where('tradeShowBanner.phase', $phase));
})->with([
    'too early' => ['2026-12-20', null],
    'leading up' => ['2027-01-05', 'upcoming'],
    'show days' => ['2027-02-04', 'live'],
    'following up' => ['2027-03-06', 'past'],
    'over' => ['2027-03-07', null],
]);

test('a lead from the show page lands in the pipeline tagged with the show', function () {
    Mail::fake();
    $this->travelTo('2027-01-20');

    $this->post(route('trade-show.store'), showLead(['message' => 'We build 120 homes a year.']))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::TradeShow)
        ->and($lead->heard_about_us)->toBe('IBS 2027')
        ->and($lead->industry)->toBe(ConsultationIndustry::Construction)
        ->and($lead->name)->toBe('Dana Builder')
        ->and($lead->position_wanted)->toBe('Estimator / Takeoffs')
        ->and($lead->message)->toContain('Meet at the booth during IBS 2027')
        ->and($lead->message)->toContain('We build 120 homes a year.');

    Mail::assertSent(NewConsultationMail::class);
});

test('a show lead needs who they are and how to reach them', function () {
    $this->post(route('trade-show.store'), [])
        ->assertSessionHasErrors(['first_name', 'last_name', 'email', 'company', 'meeting']);

    expect(Consultation::count())->toBe(0);
});

test('a booth meeting cannot be asked for once the show is over', function () {
    $this->travelTo('2027-02-10');

    $this->post(route('trade-show.store'), showLead())
        ->assertSessionHasErrors('meeting');

    $this->post(route('trade-show.store'), showLead(['meeting' => 'call']))
        ->assertSessionHasNoErrors();
});

test('an unpublished show is nowhere on the public site', function () {
    Mail::fake();
    $this->get('/sitemap.xml')->assertSee('/ibs</loc>', false);

    config(['events.show.published' => false]);
    $this->travelTo('2027-01-20');

    $this->get(route('trade-show'))->assertNotFound();
    $this->post(route('trade-show.store'), showLead())->assertNotFound();
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('tradeShowBanner', null));
    $this->get('/sitemap.xml')
        ->assertDontSee('/ibs</loc>', false);

    expect(Consultation::count())->toBe(0);
});
