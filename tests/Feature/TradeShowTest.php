<?php

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Enums\EngagementType;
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
            'offer' => null,
            'booking_url' => null,
        ],
    ]);
});

/**
 * @return array<string, mixed>
 */
function showLead(array $overrides = []): array
{
    return [
        'name' => 'Dana Builder',
        'email' => 'dana@homes.example',
        'company' => 'Ridge Line Homes',
        'position_wanted' => 'Construction Project Coordinators',
        'engagement_type' => 'part_time',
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
            ->where('show.dates', 'February 2–4, 2027')
            ->where('show.booth', 'W4963')
            ->where('show.primary_cta', 'Book a Meeting at IBS 2027')
            ->where('show.opens_at', '2027-02-02T08:00:00-08:00')
            ->where('phase', 'upcoming')
            ->has('show.roles')
            ->has('meetingOptions', 2));
});

test('the booth, venue and offer stay hidden until they are filled in', function () {
    config(['events.show.booth' => null, 'events.show.venue' => null]);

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

test('meeting buttons go to the coresched booking page once it is set, before and after the show', function (string $today) {
    $this->travelTo($today);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page->where('show.booking_url', null));

    config(['events.show.booking_url' => 'https://coresched.com/book/corepathbpocom/ibs-2027']);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page->where('show.booking_url', 'https://coresched.com/book/corepathbpocom/ibs-2027'));
})->with([
    'before' => ['2027-01-20'],
    // The page books online meetings too, so it outlasts the booth.
    'after' => ['2027-02-10'],
]);

test('the team spotlight and office tour links can be left off and put back', function () {
    config(['events.show.team.spotlight' => null, 'events.show.team.tour' => null]);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('show.team.spotlight', null)
            ->where('show.team.tour', null)
            ->has('show.team.heading'));

    config(['events.show.team.tour' => ['label' => 'Watch Our Office Tour', 'text' => 'See the office.', 'href' => '/life-at-corepath']]);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('show.team.tour.href', '/life-at-corepath')
            ->where('show.team.spotlight', null));
});

test('the page speaks to the show as it stands: before, during, after', function (string $today, string $phase, int $meetingOptions, string $primaryCta) {
    $this->travelTo($today);

    $this->get(route('trade-show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('phase', $phase)
            ->where('show.primary_cta', $primaryCta)
            ->has('meetingOptions', $meetingOptions));
})->with([
    'before' => ['2027-01-20', 'upcoming', 2, 'Book a Meeting at IBS 2027'],
    'during' => ['2027-02-03', 'live', 2, 'Visit Booth W4963 / Request a Consultation'],
    // Nobody can meet at a booth that has been packed away.
    'after' => ['2027-02-10', 'past', 1, 'Continue the Conversation — Schedule a Consultation'],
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

    $this->from(route('trade-show'))
        ->post(route('trade-show.store'), showLead())
        ->assertRedirect(route('trade-show'))
        ->assertSessionHasNoErrors();

    $lead = Consultation::sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::TradeShow)
        ->and($lead->heard_about_us)->toBe('IBS 2027')
        ->and($lead->industry)->toBe(ConsultationIndustry::Construction)
        ->and($lead->name)->toBe('Dana Builder')
        ->and($lead->position_wanted)->toBe('Construction Project Coordinators')
        ->and($lead->engagement_type)->toBe(EngagementType::PartTime)
        ->and($lead->message)->toBe('Meet at the booth during IBS 2027.');

    Mail::assertSent(NewConsultationMail::class);
});

test('a virtual consultation request goes on to the booking calendar', function () {
    Mail::fake();
    $this->travelTo('2027-01-20');

    $this->post(route('trade-show.store'), showLead(['meeting' => 'call']))
        ->assertRedirect(route('bookings.show'));

    expect(Consultation::sole()->message)->toBe('A virtual consultation.');
});

test('a show lead needs who they are and how to reach them', function () {
    $this->post(route('trade-show.store'), [])
        ->assertSessionHasErrors(['name', 'email', 'company', 'meeting']);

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
    $this->get('/sitemap.xml')->assertSee('/ibs2027</loc>', false);

    config(['events.show.published' => false]);
    $this->travelTo('2027-01-20');

    $this->get(route('trade-show'))->assertNotFound();
    $this->post(route('trade-show.store'), showLead())->assertNotFound();
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('tradeShowBanner', null));
    $this->get('/sitemap.xml')
        ->assertDontSee('/ibs2027</loc>', false);

    expect(Consultation::count())->toBe(0);
});
