<?php

use App\Enums\BookingStatus;
use App\Enums\ConsultationRequestType;
use App\Enums\MeetingMethod;
use App\Mail\ClientBookingMail;
use App\Mail\HostBookingMail;
use App\Mail\NewConsultationMail;
use App\Models\Booking;
use App\Models\BookingHost;
use App\Models\BookingSetting;
use App\Models\Consultation;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use App\Services\Calendar\MicrosoftGraphCalendar;
use App\Services\Calendar\NullCalendar;
use App\Support\BookingInvite;
use App\Support\BookingSlots;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/**
 * Every test runs on Monday 2 November 2026, 8 AM in Manila, with hosts
 * working 9 to 5 Manila time, 30-minute calls, a 15-minute gap, 12 hours'
 * notice -- so the first bookable morning is Tuesday 3 November.
 */
beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-02 08:00', 'Asia/Manila'));

    BookingSetting::current()->update([
        'meeting_minutes' => 30,
        'buffer_minutes' => 15,
        'min_notice_hours' => 12,
        'max_days_ahead' => 30,
    ]);
});

function bookingHost(): BookingHost
{
    return BookingHost::factory()->withHours()->create([
        'user_id' => User::factory()->withModules(['company'])->create()->id,
    ]);
}

/** A Manila wall-clock time as the UTC instant the page hands out. */
function manila(string $time): string
{
    return CarbonImmutable::parse($time, 'Asia/Manila')->utc()->format('Y-m-d\TH:i:s\Z');
}

/**
 * @return array<string, mixed>
 */
function bookingAnswers(array $overrides = []): array
{
    return [
        'starts_at' => manila('2026-11-03 09:00'),
        'timezone' => 'America/Chicago',
        'meeting_method' => 'teams',
        'first_name' => 'Dana',
        'last_name' => 'Reyes',
        'email' => 'dana@example.com',
        'company' => 'Reyes Builders',
        'industry' => 'construction',
        'position_wanted' => 'Estimator',
        'message' => 'We need help with takeoffs.',
        ...$overrides,
    ];
}

/** Book through the page and hand back the manage token from the redirect. */
function bookThroughPage($test, array $overrides = []): string
{
    $response = $test->post(route('bookings.store'), bookingAnswers($overrides))->assertRedirect();

    return str($response->headers->get('Location'))->afterLast('/book/manage/')->toString();
}

function slotsOn(string $date): array
{
    return app(BookingSlots::class)->between(
        CarbonImmutable::parse("{$date} 00:00", 'Asia/Manila'),
        CarbonImmutable::parse("{$date} 23:59", 'Asia/Manila'),
    );
}

// --- Which times are offered ---------------------------------------------

it('offers each half hour inside the host\'s hours, after the notice period', function (): void {
    bookingHost();

    // Today is inside the 12-hour notice; tomorrow runs 9:00 to the 16:30 start.
    expect(slotsOn('2026-11-02'))->toBe([])
        ->and(slotsOn('2026-11-03'))->toHaveCount(16)
        ->and(array_key_first(slotsOn('2026-11-03')))->toBe(manila('2026-11-03 09:00'));
});

it('keeps the buffer clear around a call already booked', function (): void {
    $host = bookingHost();
    Booking::factory()->create([
        'host_user_id' => $host->user_id,
        'starts_at' => CarbonImmutable::parse('2026-11-03 10:00', 'Asia/Manila'),
        'ends_at' => CarbonImmutable::parse('2026-11-03 10:30', 'Asia/Manila'),
    ]);

    $slots = slotsOn('2026-11-03');

    expect($slots)->toHaveKey(manila('2026-11-03 09:00'))
        ->not->toHaveKey(manila('2026-11-03 09:30'))
        ->not->toHaveKey(manila('2026-11-03 10:00'))
        ->not->toHaveKey(manila('2026-11-03 10:30'))
        ->toHaveKey(manila('2026-11-03 11:00'));
});

it('lets a date override take a day off or change its hours', function (): void {
    $host = bookingHost();
    $host->dateOverrides()->create(['date' => '2026-11-03']);
    $host->dateOverrides()->create(['date' => '2026-11-04', 'starts_at' => '13:00', 'ends_at' => '14:00']);

    expect(slotsOn('2026-11-03'))->toBe([])
        ->and(array_keys(slotsOn('2026-11-04')))->toBe([manila('2026-11-04 13:00'), manila('2026-11-04 13:30')]);
});

it('hides times the host is busy in Outlook', function (): void {
    bookingHost();

    app()->instance(CalendarGateway::class, new class extends NullCalendar
    {
        public function busy(string $mailbox, CarbonInterface $from, CarbonInterface $to): array
        {
            return [[CarbonImmutable::parse('2026-11-03 09:00', 'Asia/Manila')->utc(), CarbonImmutable::parse('2026-11-03 10:00', 'Asia/Manila')->utc()]];
        }
    });

    $slots = slotsOn('2026-11-03');

    expect($slots)->not->toHaveKey(manila('2026-11-03 09:00'))
        ->not->toHaveKey(manila('2026-11-03 09:30'))
        ->toHaveKey(manila('2026-11-03 10:00'));
});

// --- Booking ---------------------------------------------------------------

it('books a call as a lead assigned to its host and tells both sides', function (): void {
    Mail::fake();
    $host = bookingHost();

    bookThroughPage($this);

    $consultation = Consultation::query()->sole();
    $booking = Booking::query()->sole();

    expect($consultation->request_type)->toBe(ConsultationRequestType::BookedCall)
        ->and($consultation->assigned_to)->toBe($host->user_id)
        ->and($consultation->position_wanted)->toBe('Estimator')
        ->and($booking->host_user_id)->toBe($host->user_id)
        ->and($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->client_timezone)->toBe('America/Chicago')
        ->and($booking->starts_at->equalTo(CarbonImmutable::parse(manila('2026-11-03 09:00'))))->toBeTrue();

    Mail::assertQueued(ClientBookingMail::class, fn (ClientBookingMail $mail): bool => $mail->hasTo('dana@example.com') && $mail->kind === 'booked');
    Mail::assertQueued(HostBookingMail::class, fn (HostBookingMail $mail): bool => $mail->hasTo($host->user->email));
    Mail::assertNotQueued(NewConsultationMail::class);
    Mail::assertNotSent(NewConsultationMail::class);
});

it('refuses a time that has just been taken', function (): void {
    Mail::fake();
    $host = bookingHost();
    Booking::factory()->create([
        'host_user_id' => $host->user_id,
        'starts_at' => CarbonImmutable::parse('2026-11-03 09:00', 'Asia/Manila'),
        'ends_at' => CarbonImmutable::parse('2026-11-03 09:30', 'Asia/Manila'),
    ]);

    $this->post(route('bookings.store'), bookingAnswers())->assertSessionHasErrors('starts_at');

    expect(Booking::query()->count())->toBe(1);
});

it('gives the call to the host with fewer calls coming up', function (): void {
    Mail::fake();
    $busier = bookingHost();
    $quieter = bookingHost();
    Booking::factory()->create([
        'host_user_id' => $busier->user_id,
        'starts_at' => CarbonImmutable::parse('2026-11-05 15:00', 'Asia/Manila'),
        'ends_at' => CarbonImmutable::parse('2026-11-05 15:30', 'Asia/Manila'),
    ]);

    bookThroughPage($this);

    expect(Booking::query()->latest('id')->first()->host_user_id)->toBe($quieter->user_id);
});

it('is closed when no host is taking calls', function (): void {
    $this->get(route('bookings.show'))
        ->assertInertia(fn ($page) => $page->component('public/Book')->where('isOpen', false));

    $this->post(route('bookings.store'), bookingAnswers())->assertNotFound();
});

// --- The client's manage link ------------------------------------------------

it('lets the client reschedule through their private link', function (): void {
    Mail::fake();
    bookingHost();
    $token = bookThroughPage($this);

    $this->post(route('bookings.reschedule', $token), [
        'starts_at' => manila('2026-11-04 14:00'),
        'timezone' => 'America/Chicago',
    ])->assertRedirect(route('bookings.manage', $token));

    $booking = Booking::query()->sole();

    expect($booking->starts_at->equalTo(CarbonImmutable::parse(manila('2026-11-04 14:00'))))->toBeTrue()
        ->and($booking->consultation->preferred_meeting_at->equalTo($booking->starts_at))->toBeTrue();

    Mail::assertQueued(ClientBookingMail::class, fn (ClientBookingMail $mail): bool => $mail->kind === 'rescheduled');
});

it('lets the client cancel, which frees the time again', function (): void {
    Mail::fake();
    bookingHost();
    $token = bookThroughPage($this);

    $this->post(route('bookings.cancel', $token), ['reason' => 'Found a provider'])
        ->assertRedirect(route('bookings.manage', $token));

    $booking = Booking::query()->sole();

    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->cancellation_reason)->toBe('Found a provider')
        ->and(slotsOn('2026-11-03'))->toHaveKey(manila('2026-11-03 09:00'));

    Mail::assertQueued(HostBookingMail::class, fn (HostBookingMail $mail): bool => $mail->kind === 'cancelled');

    // Nothing left to change once it is cancelled.
    $this->post(route('bookings.cancel', $token))->assertForbidden();
});

it('answers an unknown manage link with not found', function (): void {
    $this->get(route('bookings.manage', 'not-a-real-token'))->assertNotFound();
});

// --- Admin -------------------------------------------------------------------

it('lets a Company admin add a host, who starts on weekday 9 to 5', function (): void {
    $admin = User::factory()->withModules(['company'])->create();
    $person = User::factory()->withModules(['company'])->create();

    $this->actingAs($admin)
        ->post(route('admin.booking.hosts.store'), ['user_id' => $person->id, 'timezone' => 'Asia/Manila'])
        ->assertRedirect(route('admin.booking.index'));

    $host = BookingHost::query()->sole();

    expect($host->user_id)->toBe($person->id)
        ->and($host->windows)->toHaveCount(5);
});

it('refuses a host who cannot open Consultations', function (): void {
    $admin = User::factory()->withModules(['company'])->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)
        ->post(route('admin.booking.hosts.store'), ['user_id' => $staff->id, 'timezone' => 'Asia/Manila'])
        ->assertSessionHasErrors('user_id');
});

it('keeps the booking screen to Company admins', function (): void {
    $this->actingAs(User::factory()->withModules(['hr'])->create())
        ->get(route('admin.booking.index'))
        ->assertForbidden();
});

// --- Outlook -----------------------------------------------------------------

it('creates the Outlook event with a Teams link in the host\'s calendar', function (): void {
    Cache::put('microsoft-graph.token', 'test-token', 60);
    Http::fake([
        'graph.microsoft.com/v1.0/users/*/events' => Http::response([
            'id' => 'event-123',
            'onlineMeeting' => ['joinUrl' => 'https://teams.example/join'],
        ]),
    ]);

    $booking = Booking::factory()->create();

    $event = (new MicrosoftGraphCalendar)->createEvent($booking->load(['consultation', 'host']));

    expect($event)->toBe(['id' => 'event-123', 'join_url' => 'https://teams.example/join']);

    Http::assertSent(fn ($request): bool => str_contains($request->url(), "/users/{$booking->host->email}/events")
        && $request['isOnlineMeeting'] === true
        && $request['onlineMeetingProvider'] === 'teamsForBusiness'
        && $request['attendees'][0]['emailAddress']['address'] === $booking->consultation->email);
});

it('renders both emails in each side\'s own time zone', function (): void {
    $host = bookingHost();
    $booking = Booking::factory()->create([
        'host_user_id' => $host->user_id,
        'starts_at' => CarbonImmutable::parse('2026-11-03 09:00', 'Asia/Manila'),
        'ends_at' => CarbonImmutable::parse('2026-11-03 09:30', 'Asia/Manila'),
        'client_timezone' => 'America/Chicago',
    ]);

    $client = (new ClientBookingMail($booking, 'raw-token', 'booked'))->render();
    $hostMail = (new HostBookingMail($booking, 'booked'))->render();

    // 9:00 AM Tuesday in Manila is 7:00 PM Monday in Chicago.
    expect($client)->toContain('Monday, November 2, 2026 at 7:00 PM')
        ->toContain(route('bookings.manage', 'raw-token'))
        ->and($hostMail)->toContain('Tuesday, November 3, 2026 at 9:00 AM');
});

it('starts with usable defaults the first time the settings are read', function (): void {
    BookingSetting::query()->delete();

    $settings = BookingSetting::current();

    expect($settings->is_enabled)->toBeTrue()
        ->and($settings->meeting_minutes)->toBe(30);

    bookingHost();

    $this->get(route('bookings.show'))
        ->assertInertia(fn ($page) => $page->where('isOpen', true)->where('meetingMinutes', 30));
});

it('puts the call in the host\'s calendar by file while Outlook sync is off', function (): void {
    $host = bookingHost();
    $booking = Booking::factory()->create(['host_user_id' => $host->user_id]);

    $booked = (new HostBookingMail($booking, 'booked'))->attachments();
    $cancelled = (new HostBookingMail($booking, 'cancelled'))->attachments();

    expect($booked)->toHaveCount(1)
        ->and($booked[0]->as)->toBe('consultation.ics')
        ->and($booked[0]->mime)->toContain('method=PUBLISH')
        ->and($cancelled[0]->mime)->toContain('method=CANCEL');

    // With sync on, Outlook already holds the event: no file to duplicate it.
    $booking->update(['outlook_event_id' => 'event-1']);

    expect((new HostBookingMail($booking, 'booked'))->attachments())->toBe([]);
});

it('books a phone call, which needs a number to ring', function (): void {
    Mail::fake();
    bookingHost();

    $this->post(route('bookings.store'), bookingAnswers(['meeting_method' => 'phone']))
        ->assertSessionHasErrors('phone');

    bookThroughPage($this, ['meeting_method' => 'phone', 'phone' => '+1 555 010 2030']);

    $booking = Booking::query()->sole();

    expect($booking->meeting_method)->toBe(MeetingMethod::Phone)
        ->and($booking->consultation->phone)->toBe('+1 555 010 2030');

    $client = (new ClientBookingMail($booking, 'raw-token', 'booked'))->render();
    $host = (new HostBookingMail($booking, 'booked'))->render();

    expect($client)->toContain('we will call you at +1 555 010 2030')
        ->and($host)->toContain('you call them at +1 555 010 2030');
});

it('creates a phone call in Outlook with the number instead of a Teams meeting', function (): void {
    Cache::put('microsoft-graph.token', 'test-token', 60);
    Http::fake(['graph.microsoft.com/v1.0/users/*/events' => Http::response(['id' => 'event-9'])]);

    $booking = Booking::factory()->create(['meeting_method' => MeetingMethod::Phone]);
    $booking->consultation->update(['phone' => '+1 555 010 2030']);

    (new MicrosoftGraphCalendar)->createEvent($booking->load(['consultation', 'host']));

    Http::assertSent(fn ($request): bool => $request['isOnlineMeeting'] === false
        && ! isset($request['onlineMeetingProvider'])
        && $request['location']['displayName'] === 'Phone call: +1 555 010 2030');
});

it('never turns what a visitor typed into a link in the emails', function (): void {
    $host = bookingHost();
    $booking = Booking::factory()->create([
        'host_user_id' => $host->user_id,
        'meeting_method' => MeetingMethod::Phone,
    ]);
    $booking->consultation->update([
        'name' => '[Verify your account](https://evil.example) Smith',
        'phone' => '[Call now](https://evil.example)',
        'company' => '**Acme** | injected',
        'message' => "# Heading\n[click](https://evil.example)",
    ]);

    $emails = [
        (new ClientBookingMail($booking, 'raw-token', 'booked'))->render(),
        (new HostBookingMail($booking, 'booked'))->render(),
    ];

    foreach ($emails as $html) {
        expect($html)->not->toContain('href="https://evil.example"')
            ->not->toContain('<strong>Acme</strong>');
    }

    expect($emails[1])->toContain('[click](https://evil.example)');
});

it('keeps a crafted name from adding lines to the calendar invite', function (): void {
    $booking = Booking::factory()->create();
    $booking->consultation->update(['name' => "Eve\r\nATTENDEE:mailto:victim@example.com"]);

    $ics = BookingInvite::ics($booking->load(['consultation', 'host']));

    expect($ics)->not->toMatch('/^ATTENDEE:mailto:victim@example\.com/m')
        ->and(preg_match_all('/^ATTENDEE/m', $ics))->toBe(1);
});
