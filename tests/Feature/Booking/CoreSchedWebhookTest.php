<?php

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Enums\ConsultationStatus;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\CoreSchedBooking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

const CORESCHED_SECRET = 'test-signing-secret';

beforeEach(function (): void {
    config(['services.coresched.webhook_secret' => CORESCHED_SECRET]);
    Mail::fake();
});

/**
 * The body CoreSched sends, with overrides merged into its booking.
 *
 * @param  array<string, mixed>  $booking
 * @return array<string, mixed>
 */
function coreSchedEvent(string $event, int $sequence = 1, array $booking = []): array
{
    return [
        'id' => fake()->uuid(),
        'event' => $event,
        'occurred_at' => now()->toIso8601String(),
        'sequence' => $sequence,
        'changes' => [],
        'booking' => [
            'uid' => 'booking-one',
            'status' => 'confirmed',
            'reference' => null,
            'starts_at' => '2026-11-10T14:00:00+00:00',
            'ends_at' => '2026-11-10T14:30:00+00:00',
            'timezone' => 'America/Chicago',
            'host' => ['name' => 'Sam Host', 'email' => 'sam@example.com'],
            'invitee' => ['name' => 'Dana Lee Cruz', 'email' => 'dana@example.com', 'phone' => '+1 555 0100'],
            'notes' => 'We need two bookkeepers.',
            'rescheduled_from_uid' => null,
            'cancellation' => null,
            ...$booking,
        ],
    ];
}

/**
 * @param  array<string, mixed>  $payload
 */
function deliverCoreSched(array $payload, string $secret = CORESCHED_SECRET, ?int $timestamp = null): TestResponse
{
    $timestamp ??= now()->getTimestamp();

    return test()->withHeaders([
        'X-Bookings-Timestamp' => (string) $timestamp,
        'X-Bookings-Signature' => 'sha256='.hash_hmac('sha256', $timestamp.'.'.json_encode($payload), $secret),
    ])->postJson(route('webhooks.coresched'), $payload);
}

test('a delivery that cannot prove it came from CoreSched is refused', function (): void {
    $payload = coreSchedEvent('booking.confirmed');

    $this->postJson(route('webhooks.coresched'), $payload)->assertUnauthorized();
    deliverCoreSched($payload, secret: 'wrong-secret')->assertUnauthorized();
    deliverCoreSched($payload, timestamp: now()->subMinutes(6)->getTimestamp())->assertUnauthorized();

    expect(Consultation::query()->count())->toBe(0);
});

test('a delivery answers 503 until the secret is set, so CoreSched retries it', function (): void {
    config(['services.coresched.webhook_secret' => null]);

    deliverCoreSched(coreSchedEvent('booking.confirmed'))->assertServiceUnavailable();

    expect(Consultation::query()->count())->toBe(0);
});

test('a confirmed booking becomes a lead owned by its host', function (): void {
    $host = User::factory()->withModules(['company'])->create(['email' => 'sam@example.com']);

    deliverCoreSched(coreSchedEvent('booking.confirmed'))
        ->assertOk()
        ->assertExactJson(['result' => 'lead_created']);

    $lead = Consultation::query()->sole();

    expect($lead->request_type)->toBe(ConsultationRequestType::BookedCall)
        ->and($lead->status)->toBe(ConsultationStatus::New)
        ->and($lead->assigned_to)->toBe($host->id)
        ->and($lead->name)->toBe('Dana Lee Cruz')
        ->and($lead->first_name)->toBe('Dana')
        ->and($lead->last_name)->toBe('Lee Cruz')
        ->and($lead->email)->toBe('dana@example.com')
        ->and($lead->phone)->toBe('+1 555 0100')
        ->and($lead->message)->toBe('We need two bookkeepers.')
        ->and($lead->preferred_meeting_at->equalTo('2026-11-10T14:00:00+00:00'))->toBeTrue()
        ->and($lead->ip_address)->toBeNull()
        ->and($lead->user_agent)->toBeNull()
        ->and($lead->activities->pluck('action')->all())->toContain(ConsultationEvent::CallBooked);

    Mail::assertNothingSent();
});

test('a booking whose host cannot work leads goes to the general contact, who is told', function (): void {
    $contact = User::factory()->withModules(['company'])->create(['email' => config('mail.contacts.general')]);
    User::factory()->create(['email' => 'sam@example.com']);

    deliverCoreSched(coreSchedEvent('booking.confirmed'))->assertOk();

    expect(Consultation::query()->sole()->assigned_to)->toBe($contact->id);

    Mail::assertSent(NewConsultationMail::class, fn (NewConsultationMail $mail): bool => $mail->hasTo(config('mail.contacts.general')));
});

test('a repeated delivery does not make a second lead or a second email', function (): void {
    $payload = coreSchedEvent('booking.confirmed');

    deliverCoreSched($payload)->assertOk();
    deliverCoreSched($payload)->assertOk()->assertExactJson(['result' => 'duplicate']);

    expect(Consultation::query()->count())->toBe(1);

    Mail::assertSentCount(1);
});

test('a rescheduled booking moves the same lead, and the replacement can then be cancelled', function (): void {
    deliverCoreSched(coreSchedEvent('booking.confirmed'))->assertOk();

    deliverCoreSched(coreSchedEvent('booking.rescheduled', booking: [
        'uid' => 'booking-two',
        'rescheduled_from_uid' => 'booking-one',
        'starts_at' => '2026-11-12T16:00:00+00:00',
    ]))->assertOk();

    deliverCoreSched(coreSchedEvent('booking.canceled', 2, [
        'uid' => 'booking-two',
        'starts_at' => '2026-11-12T16:00:00+00:00',
    ]))->assertOk();

    $lead = Consultation::query()->sole();

    expect($lead->preferred_meeting_at->equalTo('2026-11-12T16:00:00+00:00'))->toBeTrue()
        ->and($lead->activities->pluck('action')->all())->toContain(
            ConsultationEvent::CallRescheduled,
            ConsultationEvent::CallCancelled,
        );
});

test('a cancelled call goes on the timeline and leaves the status to the sales team', function (): void {
    $link = CoreSchedBooking::factory()->create([
        'uid' => 'booking-one',
        'consultation_id' => Consultation::factory()->create(['status' => ConsultationStatus::Qualified])->id,
    ]);

    deliverCoreSched(coreSchedEvent('booking.canceled', 2, [
        'cancellation' => ['reason' => 'Found another provider', 'by' => 'invitee', 'at' => now()->toIso8601String()],
    ]))->assertOk();

    $lead = $link->consultation->fresh();
    $entry = $lead->activities()->where('action', ConsultationEvent::CallCancelled)->sole();

    expect($lead->status)->toBe(ConsultationStatus::Qualified)
        ->and($entry->context['reason'])->toBe('Found another provider');

    Mail::assertNothingSent();
});

test('a cancellation that arrives before its booking still makes the lead', function (): void {
    deliverCoreSched(coreSchedEvent('booking.canceled', 2))->assertOk();
    deliverCoreSched(coreSchedEvent('booking.confirmed', 1))->assertOk()->assertExactJson(['result' => 'duplicate']);

    $lead = Consultation::query()->sole();

    expect($lead->activities->pluck('action')->all())->toContain(ConsultationEvent::CallCancelled);
});

test('an event that says nothing about the call is acknowledged and ignored', function (): void {
    deliverCoreSched(coreSchedEvent('booking.updated'))
        ->assertOk()
        ->assertExactJson(['result' => 'ignored']);

    expect(Consultation::query()->count())->toBe(0);
});

test('a booking with no usable invitee is refused', function (): void {
    deliverCoreSched(coreSchedEvent('booking.confirmed', booking: [
        'invitee' => ['name' => 'Dana', 'email' => 'not-an-email'],
    ]))->assertUnprocessable()->assertJsonValidationErrors('booking.invitee.email');

    expect(Consultation::query()->count())->toBe(0);
});
