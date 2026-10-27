<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\EngagementType;
use App\Enums\HiringTimeline;
use App\Enums\MeetingMethod;
use App\Http\Requests\RescheduleBookingRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\BookingHost;
use App\Models\BookingSetting;
use App\Support\BookingScheduler;
use App\Support\BookingSlots;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * The public booking page, and the client's private page for changing a call.
 *
 * Every booking is also a lead: it lands in Consultations assigned to its host.
 */
class BookingController extends Controller
{
    public function __construct(
        private BookingSlots $slots,
        private BookingScheduler $scheduler,
    ) {}

    public function show(Request $request): Response
    {
        $settings = BookingSetting::current();

        return Inertia::render('public/Book', [
            'isOpen' => $this->isOpen($settings),
            'meetingMinutes' => $settings->meeting_minutes,
            'month' => $this->month($request),
            'slots' => fn (): array => $this->monthSlots($request),
            'industries' => ConsultationIndustry::options(),
            'timelines' => HiringTimeline::options(),
            'engagementTypes' => EngagementType::options(),
            'meetingMethods' => MeetingMethod::options(),
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        abort_unless($this->isOpen(BookingSetting::current()), SymfonyResponse::HTTP_NOT_FOUND);

        [, $token] = $this->scheduler->book(
            $request,
            $request->answers(),
            $request->startsAt(),
            $request->validated('timezone'),
            $request->meetingMethod(),
        );

        return to_route('bookings.manage', $token);
    }

    public function manage(Request $request, string $token): Response
    {
        $booking = $this->resolve($token);
        $booking->load(['consultation:id,name,company,phone', 'host:id,name']);

        return Inertia::render('public/BookingManage', [
            'booking' => [
                'starts_at' => $booking->starts_at->toImmutable()->utc()->format('Y-m-d\TH:i:s\Z'),
                'minutes' => (int) $booking->starts_at->diffInMinutes($booking->ends_at),
                'client_timezone' => $booking->client_timezone,
                'status' => $booking->status->value,
                'join_url' => $booking->join_url,
                'meeting_method' => $booking->meeting_method->value,
                'meeting_method_label' => $booking->meeting_method->label(),
                'phone' => $booking->isPhoneCall() ? $booking->consultation->phone : null,
                'host_name' => $booking->host?->name,
                'name' => $booking->consultation->name,
                'is_changeable' => $booking->isChangeable(),
            ],
            'token' => $token,
            'month' => $this->month($request),
            'slots' => fn (): array => $booking->isChangeable() ? $this->monthSlots($request, $booking->id) : [],
        ]);
    }

    public function reschedule(RescheduleBookingRequest $request, string $token): RedirectResponse
    {
        $booking = $this->resolve($token);

        abort_unless($booking->isChangeable(), SymfonyResponse::HTTP_FORBIDDEN);

        $booking->update(['client_timezone' => $request->validated('timezone')]);

        $this->scheduler->reschedule($booking, $request->startsAt(), $token);

        return to_route('bookings.manage', $token);
    }

    public function cancel(Request $request, string $token): RedirectResponse
    {
        $booking = $this->resolve($token);

        abort_unless($booking->isChangeable(), SymfonyResponse::HTTP_FORBIDDEN);

        $reason = $request->validate(['reason' => ['nullable', 'string', 'max:2000']])['reason'] ?? null;

        $this->scheduler->cancel($booking, $reason);

        return to_route('bookings.manage', $token);
    }

    private function resolve(string $token): Booking
    {
        $booking = Booking::findByToken($token);

        abort_if($booking === null, SymfonyResponse::HTTP_NOT_FOUND);

        return $booking;
    }

    /**
     * Open for bookings when switched on and somebody is there to take them.
     */
    private function isOpen(BookingSetting $settings): bool
    {
        return $settings->is_enabled && BookingHost::query()->active()->exists();
    }

    /**
     * The month being browsed, as Y-m. Anything malformed falls back to now.
     */
    private function month(Request $request): string
    {
        $month = (string) $request->query('month');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? $month : now()->format('Y-m');
    }

    /**
     * Every open start in the month, padded a day either side so the browser
     * can file them under the visitor's own dates without losing the edges.
     *
     * @return list<string>
     */
    private function monthSlots(Request $request, ?int $ignoringBookingId = null): array
    {
        $month = CarbonImmutable::createFromFormat('Y-m-d', $this->month($request).'-01', 'UTC')->startOfDay();

        return array_keys($this->slots->between(
            $month->subDay(),
            $month->endOfMonth()->addDay(),
            ignoringBookingId: $ignoringBookingId,
        ));
    }
}
