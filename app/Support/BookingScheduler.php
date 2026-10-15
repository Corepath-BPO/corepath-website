<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Enums\ConsultationEvent;
use App\Enums\ConsultationRequestType;
use App\Enums\MeetingMethod;
use App\Mail\ClientBookingMail;
use App\Mail\HostBookingMail;
use App\Models\Booking;
use App\Models\BookingHost;
use App\Models\BookingSetting;
use App\Models\User;
use App\Services\Calendar\CalendarGateway;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Booking, moving and cancelling a consultation call.
 *
 * The slot is claimed inside a transaction that locks the host rows, so two
 * visitors choosing the same time one second apart cannot both get it. The
 * Outlook event and the emails go out after the commit: a calendar or mail
 * outage must never cost a lead that has already been stored.
 */
class BookingScheduler
{
    public function __construct(
        private BookingSlots $slots,
        private CalendarGateway $calendar,
    ) {}

    /**
     * @param  array<string, mixed>  $answers  The client's preparation answers.
     * @return array{0: Booking, 1: string} the booking and the raw manage token
     */
    public function book(Request $request, array $answers, CarbonImmutable $startsAt, string $clientTimezone, MeetingMethod $method = MeetingMethod::Teams): array
    {
        [$token, $hash] = Booking::newManageToken();

        $booking = DB::transaction(function () use ($request, $answers, $startsAt, $clientTimezone, $method, $hash): Booking {
            $hostId = $this->claim($startsAt);
            $host = User::query()->findOrFail($hostId);

            $consultation = LeadIntake::record(
                $request,
                [...$answers, 'preferred_meeting_at' => $startsAt->setTimezone(config('app.timezone'))],
                ConsultationRequestType::BookedCall,
                owner: $host,
                notifyTeam: false,
            );

            return Booking::query()->create([
                'consultation_id' => $consultation->id,
                'host_user_id' => $host->id,
                'starts_at' => $startsAt->setTimezone(config('app.timezone')),
                'ends_at' => $startsAt->addMinutes(BookingSetting::current()->meeting_minutes)->setTimezone(config('app.timezone')),
                'client_timezone' => $clientTimezone,
                'meeting_method' => $method,
                'status' => BookingStatus::Confirmed,
                'manage_token_hash' => $hash,
            ]);
        });

        $booking->load(['consultation', 'host']);

        $this->putInCalendar($booking);
        $this->record($booking, ConsultationEvent::CallBooked);

        Mail::to($booking->consultation->email, $booking->consultation->name)
            ->send(new ClientBookingMail($booking, $token, 'booked'));
        Mail::to($booking->host)->send(new HostBookingMail($booking, 'booked'));

        return [$booking, $token];
    }

    /**
     * Move the call. The same host keeps it when they are free at the new
     * time; otherwise it passes to whoever is, and the first host is told.
     */
    public function reschedule(Booking $booking, CarbonImmutable $startsAt, string $token): void
    {
        $previousHost = $booking->host;

        DB::transaction(function () use ($booking, $startsAt): void {
            $hostId = $this->claim($startsAt, $booking);

            $booking->update([
                'host_user_id' => $hostId,
                'starts_at' => $startsAt->setTimezone(config('app.timezone')),
                'ends_at' => $startsAt->addMinutes(BookingSetting::current()->meeting_minutes)->setTimezone(config('app.timezone')),
            ]);

            $booking->consultation->update(['preferred_meeting_at' => $startsAt->setTimezone(config('app.timezone'))]);
        });

        $booking->load(['consultation', 'host']);
        $hostChanged = $previousHost?->id !== $booking->host_user_id;

        if ($hostChanged) {
            // The event lives in the old host's calendar; cancel it there and
            // write a new one in the new host's.
            $this->safely(fn () => $booking->outlook_event_id && $previousHost
                ? $this->calendar->cancelEvent($booking->replicate()->setRelation('host', $previousHost), 'This consultation has moved to a colleague.')
                : null);
            $booking->update(['outlook_event_id' => null, 'join_url' => null]);
            $this->putInCalendar($booking);

            if ($previousHost !== null) {
                Mail::to($previousHost)->send(new HostBookingMail($booking, 'reassigned'));
            }
        } elseif ($booking->outlook_event_id) {
            $this->safely(fn () => $this->calendar->moveEvent($booking));
        } else {
            $this->putInCalendar($booking);
        }

        $this->record($booking, ConsultationEvent::CallRescheduled);

        Mail::to($booking->consultation->email, $booking->consultation->name)
            ->send(new ClientBookingMail($booking, $token, 'rescheduled'));
        Mail::to($booking->host)->send(new HostBookingMail($booking, 'rescheduled'));
    }

    public function cancel(Booking $booking, ?string $reason): void
    {
        $booking->update([
            'status' => BookingStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        $booking->load(['consultation', 'host']);

        if ($booking->outlook_event_id && $booking->host) {
            $this->safely(fn () => $this->calendar->cancelEvent($booking, $reason));
        }

        $this->record($booking, ConsultationEvent::CallCancelled, ['reason' => $reason]);

        Mail::to($booking->consultation->email, $booking->consultation->name)
            ->send(new ClientBookingMail($booking, null, 'cancelled'));

        if ($booking->host) {
            Mail::to($booking->host)->send(new HostBookingMail($booking, 'cancelled'));
        }
    }

    /**
     * Lock the hosts, re-check the slot against the live calendar, and return
     * the host who gets it -- or refuse, if the time has just gone.
     */
    private function claim(CarbonImmutable $startsAt, ?Booking $moving = null): int
    {
        BookingHost::query()->active()->lockForUpdate()->get();

        $hostId = $this->slots->pickHost(
            $this->slots->hostsFreeAt($startsAt, $moving?->id),
            $moving?->host_user_id,
        );

        if ($hostId === null) {
            throw ValidationException::withMessages([
                'starts_at' => __('That time was just taken. Please choose another.'),
            ]);
        }

        return $hostId;
    }

    private function putInCalendar(Booking $booking): void
    {
        $this->safely(function () use ($booking): void {
            $event = $this->calendar->createEvent($booking);

            $booking->update(['outlook_event_id' => $event['id'], 'join_url' => $event['join_url']]);
        });
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function record(Booking $booking, ConsultationEvent $event, array $extra = []): void
    {
        $booking->consultation->recordActivity($event, [
            'starts_at' => $booking->starts_at->toIso8601String(),
            'host_name' => $booking->host?->name,
            // The client is emailed about every one of these.
            'notified' => true,
            'to' => $booking->consultation->email,
            ...$extra,
        ]);
    }

    /**
     * Calendar calls are best effort: the booking stands without them, the
     * client still has the emailed invite, and the failure is reported.
     */
    private function safely(callable $call): void
    {
        try {
            $call();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
