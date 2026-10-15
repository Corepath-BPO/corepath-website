<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveBookingHostRequest;
use App\Http\Requests\StoreBookingDateOverrideRequest;
use App\Http\Requests\UpdateBookingSettingsRequest;
use App\Models\Booking;
use App\Models\BookingAvailabilityWindow;
use App\Models\BookingDateOverride;
use App\Models\BookingHost;
use App\Models\BookingSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who takes consultation calls and when: the booking page's rules, its hosts,
 * their weekly hours, and the dates that differ.
 */
class BookingSettingsController extends Controller
{
    public function index(): Response
    {
        $settings = BookingSetting::current();

        return Inertia::render('admin/booking/Index', [
            'settings' => $settings->only(['is_enabled', 'meeting_minutes', 'buffer_minutes', 'min_notice_hours', 'max_days_ahead']),
            'outlookSync' => (bool) config('services.microsoft_graph.calendar_sync'),
            'publicUrl' => route('bookings.show'),
            'hosts' => BookingHost::query()
                ->with(['user:id,name,email', 'windows', 'dateOverrides' => fn ($query) => $query->whereDate('date', '>=', today())])
                ->get()
                ->map(fn (BookingHost $host): array => [
                    'id' => $host->id,
                    'name' => $host->user?->name,
                    'email' => $host->user?->email,
                    'timezone' => $host->timezone,
                    'is_active' => $host->is_active,
                    'windows' => $host->windows->map(fn (BookingAvailabilityWindow $window): array => [
                        'weekday' => $window->weekday,
                        'starts_at' => substr((string) $window->starts_at, 0, 5),
                        'ends_at' => substr((string) $window->ends_at, 0, 5),
                    ])->values(),
                    'overrides' => $host->dateOverrides->map(fn (BookingDateOverride $override): array => [
                        'id' => $override->id,
                        'date' => $override->date->format('Y-m-d'),
                        'date_label' => $override->date->format('D, M j, Y'),
                        'starts_at' => $override->starts_at ? substr((string) $override->starts_at, 0, 5) : null,
                        'ends_at' => $override->ends_at ? substr((string) $override->ends_at, 0, 5) : null,
                    ])->values(),
                ])
                ->values(),
            'candidates' => User::query()
                ->withModuleAccess(Module::Company)
                ->whereNotIn('id', BookingHost::query()->select('user_id'))
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'upcoming' => Booking::query()
                ->confirmed()
                ->where('starts_at', '>=', now())
                ->with(['consultation:id,name,company', 'host:id,name'])
                ->orderBy('starts_at')
                ->limit(20)
                ->get()
                ->map(fn (Booking $booking): array => [
                    'id' => $booking->id,
                    'consultation_id' => $booking->consultation_id,
                    'client' => $booking->consultation?->name,
                    'company' => $booking->consultation?->company,
                    'host' => $booking->host?->name,
                    'starts_at' => $booking->starts_at->format('D, M j, g:ia'),
                    'status' => BookingStatus::Confirmed->label(),
                    'meeting_method_label' => $booking->meeting_method->label(),
                ]),
        ]);
    }

    public function updateSettings(UpdateBookingSettingsRequest $request): RedirectResponse
    {
        BookingSetting::current()->update([...$request->validated(), 'updated_by' => $request->user()->id]);

        return $this->done(__('Booking settings saved.'));
    }

    public function storeHost(SaveBookingHostRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $host = BookingHost::query()->create([
                'user_id' => $request->validated('user_id'),
                'timezone' => $request->validated('timezone'),
            ]);

            // Monday to Friday, nine to five, so a new host is bookable
            // straight away and only the exceptions need editing.
            foreach (range(1, 5) as $weekday) {
                $host->windows()->create(['weekday' => $weekday, 'starts_at' => '09:00', 'ends_at' => '17:00']);
            }
        });

        return $this->done(__('Host added with weekday 9–5 hours.'));
    }

    public function updateHost(SaveBookingHostRequest $request, BookingHost $host): RedirectResponse
    {
        DB::transaction(function () use ($request, $host): void {
            $host->update($request->safe()->only(['timezone', 'is_active']));

            if ($request->has('windows')) {
                $host->windows()->delete();
                $host->windows()->createMany($request->validated('windows'));
            }
        });

        return $this->done(__('Host saved.'));
    }

    /**
     * Calls already booked with them stay booked; they just get no new ones.
     */
    public function destroyHost(BookingHost $host): RedirectResponse
    {
        $host->delete();

        return $this->done(__('Host removed. Calls already booked with them are unchanged.'));
    }

    public function storeOverride(StoreBookingDateOverrideRequest $request, BookingHost $host): RedirectResponse
    {
        $host->dateOverrides()->create($request->validated());

        return $this->done(__('Date saved.'));
    }

    public function destroyOverride(BookingHost $host, BookingDateOverride $override): RedirectResponse
    {
        abort_unless($override->booking_host_id === $host->id, 404);

        $override->delete();

        return $this->done(__('Date removed.'));
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('admin.booking.index');
    }
}
