<?php

namespace App\Http\Controllers;

use App\Enums\ConsultationIndustry;
use App\Enums\ConsultationRequestType;
use App\Enums\EngagementType;
use App\Http\Requests\StoreTradeShowLeadRequest;
use App\Support\LeadIntake;
use App\Support\TradeShow;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The trade show page at /ibs2027 -- where the booth's QR code lands -- and the
 * leads it collects.
 *
 * The show itself lives in config/events.php. Every lead is tagged with the
 * show's name, so the pipeline can say what the booth actually brought in.
 * A booth meeting is confirmed by email; somebody asking for a call is sent
 * on to the booking calendar to pick a time.
 */
class TradeShowController extends Controller
{
    public function show(): Response
    {
        abort_unless(TradeShow::isPublished(), 404);

        $show = config('events.show');
        $phase = TradeShow::phase();

        return Inertia::render('public/TradeShow', [
            'show' => [
                ...collect($show)->except(['published', 'starts_on', 'ends_on', 'banner_from', 'follow_up_until', 'phases'])->all(),
                'dates' => TradeShow::dates(),
                ...$show['phases'][$phase],
            ],
            'phase' => $phase,
            'meetingOptions' => TradeShow::meetingOptions(),
            'engagementTypes' => EngagementType::options(),
        ]);
    }

    public function store(StoreTradeShowLeadRequest $request): RedirectResponse
    {
        abort_unless(TradeShow::isPublished(), 404);

        LeadIntake::record(
            $request,
            [
                ...$request->safe()->except(['meeting']),
                'industry' => ConsultationIndustry::Construction,
                'heard_about_us' => config('events.show.short_name'),
                'message' => $request->leadMessage(),
            ],
            ConsultationRequestType::TradeShow,
        );

        if ($request->wantsCall()) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Thank you. Pick a time below and we will send you the video call link.'),
            ]);

            return to_route('bookings.show');
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Thank you. We have your details and will confirm your booth meeting time with you by email within one business day.'),
        ]);

        return back();
    }
}
