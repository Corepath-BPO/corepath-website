<?php

namespace App\Support;

use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Enums\Module;
use App\Mail\NewConsultationMail;
use App\Models\Consultation;
use App\Models\CoreSchedBooking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Keeps the lead pipeline in step with bookings taken in CoreSched.
 *
 * CoreSched owns the call and emails the client and host about it, so nothing
 * here emails a client. A lead's status is the sales team's and is never moved
 * by a booking event; a cancelled call only goes on the timeline.
 *
 * Deliveries can repeat and arrive out of order. The booking's sequence drops
 * a repeat or a late retry, and every lifecycle event carries the whole
 * booking, so one arriving ahead of the booking's first event still makes the
 * lead rather than being lost.
 */
class CoreSchedBookingSync
{
    private const BOOKED_EVENTS = ['booking.requested', 'booking.confirmed', 'booking.rescheduled'];

    private const CANCELLED_EVENTS = ['booking.canceled', 'booking.declined'];

    /**
     * @param  array<string, mixed>  $booking
     * @return string What was done, which CoreSched logs against the delivery.
     */
    public function receive(string $event, int $sequence, array $booking): string
    {
        if (! in_array($event, [...self::BOOKED_EVENTS, ...self::CANCELLED_EVENTS], true)) {
            return 'ignored';
        }

        $newLeadWithoutOwner = null;

        $result = DB::transaction(function () use ($event, $sequence, $booking, &$newLeadWithoutOwner): string {
            $link = CoreSchedBooking::query()->where('uid', $booking['uid'])->lockForUpdate()->first();

            if ($link !== null && $sequence <= $link->sequence) {
                return 'duplicate';
            }

            $startsAt = CarbonImmutable::parse($booking['starts_at'])->setTimezone(config('app.timezone'));
            $result = 'updated';

            if ($link !== null) {
                $link->update(['sequence' => $sequence]);
                $consultation = $link->consultation;
            } else {
                $replaced = $this->replacedBooking($booking);

                if ($replaced !== null) {
                    $consultation = $replaced->consultation;
                    $consultation->update(['preferred_meeting_at' => $startsAt]);
                    $this->recordCall($consultation, ConsultationEvent::CallRescheduled, $booking, $startsAt);
                } else {
                    $host = $this->host($booking);
                    $consultation = $this->createLead($booking, $startsAt, $host);
                    $this->recordCall($consultation, ConsultationEvent::CallBooked, $booking, $startsAt);
                    $newLeadWithoutOwner = $host === null ? $consultation : null;
                    $result = 'lead_created';
                }

                CoreSchedBooking::query()->create([
                    'consultation_id' => $consultation->id,
                    'uid' => $booking['uid'],
                    'sequence' => $sequence,
                ]);
            }

            if (in_array($event, self::CANCELLED_EVENTS, true)) {
                $this->recordCall($consultation, ConsultationEvent::CallCancelled, $booking, $startsAt, [
                    'reason' => $booking['cancellation']['reason'] ?? null,
                ]);
            }

            return $result;
        });

        // Outside the transaction: a mail failure must not undo the lead.
        if ($newLeadWithoutOwner !== null) {
            Mail::to(config('mail.contacts.general'))->send(new NewConsultationMail($newLeadWithoutOwner));
        }

        return $result;
    }

    /**
     * The earlier booking this one replaces, when we know of it.
     *
     * @param  array<string, mixed>  $booking
     */
    private function replacedBooking(array $booking): ?CoreSchedBooking
    {
        $uid = $booking['rescheduled_from_uid'] ?? null;

        return $uid === null ? null : CoreSchedBooking::query()->where('uid', $uid)->first();
    }

    /**
     * The staff member taking the call, when they can work leads here.
     *
     * @param  array<string, mixed>  $booking
     */
    private function host(array $booking): ?User
    {
        $email = $booking['host']['email'] ?? null;

        return $email === null
            ? null
            : User::query()->withModuleAccess(Module::Company)->where('email', $email)->first();
    }

    /**
     * @param  array<string, mixed>  $booking
     */
    private function createLead(array $booking, CarbonImmutable $startsAt, ?User $host): Consultation
    {
        $name = trim($booking['invitee']['name']);
        [$firstName, $lastName] = array_pad(explode(' ', $name, 2), 2, null);

        return LeadIntake::record(
            null,
            [
                'name' => $name,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $booking['invitee']['email'],
                'phone' => $booking['invitee']['phone'] ?? null,
                'message' => $booking['notes'] ?? null,
                'preferred_meeting_at' => $startsAt,
            ],
            ConsultationRequestType::BookedCall,
            owner: $host,
            notifyTeam: false,
        );
    }

    /**
     * @param  array<string, mixed>  $booking
     * @param  array<string, mixed>  $extra
     */
    private function recordCall(Consultation $consultation, ConsultationEvent $event, array $booking, CarbonImmutable $startsAt, array $extra = []): void
    {
        $consultation->recordActivity($event, [
            'starts_at' => $startsAt->toIso8601String(),
            'host_name' => $booking['host']['name'] ?? null,
            // CoreSched emails the client about every one of these.
            'notified' => true,
            'to' => $consultation->email,
            ...$extra,
        ]);
    }
}
