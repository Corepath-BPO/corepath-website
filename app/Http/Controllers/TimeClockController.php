<?php

namespace App\Http\Controllers;

use App\Enums\RestBreak;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\PunchDevice;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TimeClockController extends Controller
{
    /**
     * How soon after a punch another is taken as the same tap repeated.
     *
     * The card swaps its buttons the moment a punch lands, so the second click
     * of a double-click falls on whatever button now sits under the pointer:
     * Start Meal Break becomes End Meal Break, and a break was recorded as
     * starting and ending in the same second. Nobody takes a meal break, or
     * works a shift, shorter than this.
     */
    public const REPEAT_WINDOW_SECONDS = 60;

    /**
     * The moment a punch made right now would be stamped with.
     *
     * The card's clock used to tick on the device's own time while punches are
     * stamped with the server's, so a device running slow showed 10:02:40 as
     * the punch was recorded at 10:03. The card reads this instead and shows
     * the clock the punch is actually taken on, in the timezone it is
     * reported in.
     */
    public function now(): JsonResponse
    {
        return response()->json([
            'now' => now()->getTimestampMs(),
            'timezone' => config('app.timezone'),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Start a shift.
     *
     * Every punch-in opens a new shift, so a staff member can work more than
     * one in a day — overtime, or an emergency that brings them back in after
     * they have already punched out. The only thing that blocks a punch-in is
     * a shift that is still open.
     */
    public function punchIn(Request $request): RedirectResponse
    {
        $user = $request->user();

        return $this->oneAtATime($user, function () use ($request, $user): RedirectResponse {
            if (($open = TimeEntry::openShiftFor($user)) !== null) {
                return $this->error(__('You are still punched in from :time. Punch out before starting another shift.', [
                    'time' => $open->clock_in_at->format('M j, g:i A'),
                ]));
            }

            // A double-click on Punch Out lands its second click on Punch In.
            $lastPunchOut = TimeEntry::query()
                ->where('user_id', $user->id)
                ->max('clock_out_at');

            if ($this->isRepeat($lastPunchOut === null ? null : Carbon::parse($lastPunchOut))) {
                return $this->repeat(Carbon::parse($lastPunchOut));
            }

            $device = PunchDevice::from($request);

            TimeEntry::create([
                'user_id' => $user->id,
                'work_date' => Carbon::today(),
                'clock_in_at' => now(),
                'clock_in_device_type' => $device['type'],
                'clock_in_device' => $device['label'],
                'clock_in_ip' => $device['ip'],
            ]);

            return $this->success(__('Punched in. Have a great shift!'));
        });
    }

    public function startMealBreak(Request $request): RedirectResponse
    {
        $user = $request->user();

        return $this->oneAtATime($user, function () use ($user): RedirectResponse {
            $entry = TimeEntry::openShiftFor($user);

            if ($entry === null) {
                return $this->error(__('You need to be punched in to start a meal break.'));
            }

            if ($entry->meal_break_start_at !== null) {
                return $this->error(__('You have already started your meal break.'));
            }

            if (($active = $entry->activeRestBreak()) !== null) {
                return $this->error(__('End your :break first.', ['break' => Str::lower($active->label())]));
            }

            if ($this->isRepeat($entry->lastPunchAt())) {
                return $this->repeat($entry->lastPunchAt());
            }

            $entry->update(['meal_break_start_at' => now()]);

            return $this->success(__('Meal break started.'));
        });
    }

    public function endMealBreak(Request $request): RedirectResponse
    {
        $user = $request->user();

        return $this->oneAtATime($user, function () use ($user): RedirectResponse {
            $entry = TimeEntry::openShiftFor($user);

            if ($entry === null || $entry->meal_break_start_at === null || $entry->meal_break_end_at !== null) {
                return $this->error(__('No meal break is currently in progress.'));
            }

            if ($this->isRepeat($entry->lastPunchAt())) {
                return $this->repeat($entry->lastPunchAt());
            }

            $entry->update(['meal_break_end_at' => now()]);

            return $this->success(__('Welcome back from your meal break.'));
        });
    }

    /**
     * Start one of the two paid rest breaks.
     *
     * Optional, once each per shift, and each in its own part of the shift: see
     * RestBreak.
     */
    public function startRestBreak(Request $request, RestBreak $restBreak): RedirectResponse
    {
        $user = $request->user();

        return $this->oneAtATime($user, function () use ($user, $restBreak): RedirectResponse {
            $entry = TimeEntry::openShiftFor($user);
            $name = Str::lower($restBreak->label());

            if ($entry === null) {
                return $this->error(__('You need to be punched in to start a break.'));
            }

            if ($entry->restBreakStart($restBreak) !== null) {
                return $this->error(__('You have already taken your :break.', ['break' => $name]));
            }

            if ($entry->status() === 'on_break') {
                return $this->error(__('End the break you are on first.'));
            }

            if (! $entry->offersRestBreak($restBreak)) {
                return $this->error($restBreak === RestBreak::Morning
                    ? __('The morning break is only available before your meal break ends, in the first :hours hours of your shift.', ['hours' => RestBreak::SWITCH_AFTER_HOURS])
                    : __('Your afternoon break opens after your meal break, or at :time.', ['time' => $entry->restBreakSwitchAt()->format('g:i A')]));
            }

            if ($this->isRepeat($entry->lastPunchAt())) {
                return $this->repeat($entry->lastPunchAt());
            }

            $entry->update([$restBreak->startField().'_at' => now()]);

            return $this->success(__(':break started. You have :minutes minutes.', [
                'break' => $restBreak->label(),
                'minutes' => RestBreak::ALLOWED_MINUTES,
            ]));
        });
    }

    public function endRestBreak(Request $request, RestBreak $restBreak): RedirectResponse
    {
        $user = $request->user();

        return $this->oneAtATime($user, function () use ($user, $restBreak): RedirectResponse {
            $entry = TimeEntry::openShiftFor($user);
            $name = Str::lower($restBreak->label());

            if ($entry?->activeRestBreak() !== $restBreak) {
                return $this->error(__('No :break is currently in progress.', ['break' => $name]));
            }

            if ($this->isRepeat($entry->lastPunchAt())) {
                return $this->repeat($entry->lastPunchAt());
            }

            $entry->update([$restBreak->endField().'_at' => now()]);

            return $this->success(__('Welcome back from your :break.', ['break' => $name]));
        });
    }

    public function punchOut(Request $request): RedirectResponse
    {
        $user = $request->user();

        return $this->oneAtATime($user, function () use ($request, $user): RedirectResponse {
            $entry = TimeEntry::openShiftFor($user);

            if ($entry === null) {
                return $this->error(__('You are not currently punched in.'));
            }

            if ($this->isRepeat($entry->lastPunchAt())) {
                return $this->repeat($entry->lastPunchAt());
            }

            // Auto-close an open meal break on punch out.
            if ($entry->meal_break_start_at !== null && $entry->meal_break_end_at === null) {
                $entry->meal_break_end_at = now();
            }

            if (($active = $entry->activeRestBreak()) !== null) {
                $entry->{$active->endField().'_at'} = now();
            }

            $device = PunchDevice::from($request);

            $entry->clock_out_at = now();
            $entry->clock_out_device_type = $device['type'];
            $entry->clock_out_device = $device['label'];
            $entry->clock_out_ip = $device['ip'];
            $entry->worked_minutes = $entry->calculateWorkedMinutes();
            $entry->save();

            return $this->success(__('Punched out. See you next shift!'));
        });
    }

    /**
     * Run one person's punch with their other punches held off until it lands.
     *
     * Both clicks of a double-click reach the server together, and without
     * this each reads the shift before the other has written it -- two
     * punch-ins then open two shifts. Locking the user row queues the second
     * behind the first, so it sees the punch it is repeating.
     *
     * @param  Closure(): RedirectResponse  $punch
     */
    private function oneAtATime(User $user, Closure $punch): RedirectResponse
    {
        return DB::transaction(function () use ($user, $punch): RedirectResponse {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            return $punch();
        });
    }

    private function isRepeat(?CarbonInterface $lastPunch): bool
    {
        return $lastPunch !== null
            && $lastPunch->greaterThan(now()->subSeconds(self::REPEAT_WINDOW_SECONDS));
    }

    /**
     * Ignore a punch that follows the last one too closely to be meant.
     *
     * Said as information rather than an error: the punch the person wanted
     * is already on record, and the page reloads showing it.
     */
    private function repeat(CarbonInterface $lastPunch): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'info', 'message' => __('Your last punch was at :time, a moment ago, so that tap was not recorded. Wait a minute if you meant to punch again.', [
            'time' => $lastPunch->format('g:i:s A'),
        ])]);

        return back();
    }

    private function success(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    private function error(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return back();
    }
}
